<?php
declare(strict_types=1);

final class LoanModel
{
    public function __construct(private PDO $db) {}

    public function borrow(int $bookId, int $userId, int $adminId, ?string $description): array
    {
        $this->db->beginTransaction();
        try {
            $book = $this->lockOne('SELECT id, quantity FROM books WHERE id=:id FOR UPDATE', ['id'=>$bookId]);
            if (!$book) throw new ApiException(404, 'Không tìm thấy sách.');
            $user = $this->lockOne('SELECT id, type, status FROM users WHERE id=:id FOR UPDATE', ['id'=>$userId]);
            if (!$user || (int)$user['status'] !== 1) throw new ApiException(409, 'Bạn đọc không hoạt động.');
            $rule = $this->lockOne('SELECT max_books, loan_days FROM loan_rules WHERE user_type=:type', ['type'=>(int)$user['type']]);
            if (!$rule) throw new ApiException(409, 'Chưa cấu hình quy định mượn cho loại bạn đọc.');
            $stmt=$this->db->prepare('SELECT COUNT(*) FROM book_transactions WHERE user_id=:user AND return_actual_date IS NULL');$stmt->execute(['user'=>$userId]);
            if ((int)$stmt->fetchColumn() >= (int)$rule['max_books']) throw new ApiException(409, 'Bạn đọc đã đạt giới hạn số sách được mượn.');
            $stmt=$this->db->prepare('SELECT COUNT(*) FROM book_transactions WHERE book_id=:book AND return_actual_date IS NULL');$stmt->execute(['book'=>$bookId]);
            if ((int)$stmt->fetchColumn() >= (int)$book['quantity']) throw new ApiException(409, 'Sách đã hết, không thể mượn thêm.');
            $days = (int) $rule['loan_days'];
            $stmt=$this->db->prepare('INSERT INTO book_transactions (book_id,user_id,borrowed_date,return_plan_date,lend_admin_id,description) VALUES (:book,:user,CURDATE(),DATE_ADD(CURDATE(), INTERVAL ' . $days . ' DAY),:admin,:description)');
            $stmt->bindValue(':book',$bookId,PDO::PARAM_INT);$stmt->bindValue(':user',$userId,PDO::PARAM_INT);$stmt->bindValue(':admin',$adminId,PDO::PARAM_INT);$stmt->bindValue(':description',$description,PDO::PARAM_STR);$stmt->execute();
            $id=(int)$this->db->lastInsertId();$this->db->commit();return $this->find($id);
        } catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }

    public function returnBook(int $id, int $adminId): array
    {
        $this->db->beginTransaction();
        try{$row=$this->lockOne('SELECT id,return_actual_date FROM book_transactions WHERE id=:id FOR UPDATE',['id'=>$id]);if(!$row)throw new ApiException(404,'Không tìm thấy phiếu mượn.');if($row['return_actual_date']!==null)throw new ApiException(409,'Phiếu mượn đã được trả trước đó.');$s=$this->db->prepare('UPDATE book_transactions SET return_actual_date=CURDATE(),return_admin_id=:admin WHERE id=:id AND return_actual_date IS NULL');$s->execute(['admin'=>$adminId,'id'=>$id]);$this->db->commit();return $this->find($id);}catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }

    public function renew(int $id, ?int $ownerUserId, ?int $adminId): array
    {
        $this->db->beginTransaction();
        try{$row=$this->lockOne('SELECT bt.*,u.type,u.id AS owner_id,lr.renew_days,lr.max_renew FROM book_transactions bt INNER JOIN users u ON u.id=bt.user_id INNER JOIN loan_rules lr ON lr.user_type=u.type WHERE bt.id=:id FOR UPDATE',['id'=>$id]);if(!$row)throw new ApiException(404,'Không tìm thấy phiếu mượn.');if($ownerUserId!==null&&(int)$row['owner_id']!==$ownerUserId)throw new ApiException(403,'Bạn không có quyền gia hạn phiếu mượn của người khác.');if($row['return_actual_date']!==null)throw new ApiException(409,'Phiếu đã trả, không thể gia hạn.');if((int)$row['renew_count'] >= (int)$row['max_renew'])throw new ApiException(409,'Phiếu đã dùng hết số lần gia hạn.');if(strtotime($row['return_plan_date'])<strtotime(date('Y-m-d')))throw new ApiException(409,'Phiếu đã quá hạn, không thể gia hạn.');$days=(int)$row['renew_days'];$s=$this->db->prepare('UPDATE book_transactions SET return_plan_date=DATE_ADD(return_plan_date, INTERVAL '.$days.' DAY),renew_count=renew_count+1 WHERE id=:id AND return_actual_date IS NULL');$s->bindValue(':id',$id,PDO::PARAM_INT);$s->execute();$this->db->commit();return $this->find($id);}catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }

    public function ledger(array $query): array
    {
        $where=['1=1'];$params=[];$q=trim((string)($query['q']??''));if($q!==''){if(mb_strlen($q)>100)throw new ApiException(422,'Từ khóa quá dài.');$where[]='(b.name LIKE :q1 OR u.name LIKE :q2 OR u.email LIKE :q3 OR u.user_code LIKE :q4)';foreach(['q1','q2','q3','q4'] as $k)$params[$k]='%'.$q.'%';}if(($query['status']??'')==='open')$where[]='bt.return_actual_date IS NULL';if(($query['status']??'')==='returned')$where[]='bt.return_actual_date IS NOT NULL';$paging=pagination_params(array_merge(['per_page'=>10],$query));if(!in_array($paging['per_page'],[10,20],true))throw new ApiException(422,'Chỉ hỗ trợ 10 hoặc 20 dòng/trang.');$w=implode(' AND ',$where);$from=' FROM book_transactions bt INNER JOIN books b ON b.id=bt.book_id INNER JOIN users u ON u.id=bt.user_id';$s=$this->db->prepare('SELECT COUNT(*)'.$from.' WHERE '.$w);$this->bind($s,$params);$s->execute();$total=(int)$s->fetchColumn();$s=$this->db->prepare('SELECT bt.id,bt.book_id,bt.user_id,b.name AS book_name,u.name AS user_name,u.user_code,bt.borrowed_date,bt.return_plan_date,bt.return_actual_date,bt.renew_count,bt.description'.$from.' WHERE '.$w.' ORDER BY bt.borrowed_date DESC,bt.id DESC LIMIT :limit OFFSET :offset');$this->bind($s,$params);$s->bindValue(':limit',$paging['per_page'],PDO::PARAM_INT);$s->bindValue(':offset',$paging['offset'],PDO::PARAM_INT);$s->execute();$items=$s->fetchAll();foreach($items as &$item){$item['id']=(int)$item['id'];$item['book_id']=(int)$item['book_id'];$item['user_id']=(int)$item['user_id'];$item['renew_count']=(int)$item['renew_count'];}$items=array_values($items);return ['items'=>$items,'pagination'=>['page'=>(int)$paging['page'],'per_page'=>(int)$paging['per_page'],'total'=>$total,'total_pages'=>max(1,(int)ceil($total/$paging['per_page']))]];
    }

    public function find(int $id): array { $row=$this->lockOne('SELECT bt.id,bt.book_id,bt.user_id,b.name AS book_name,u.name AS user_name,bt.borrowed_date,bt.return_plan_date,bt.return_actual_date,bt.renew_count,bt.description FROM book_transactions bt INNER JOIN books b ON b.id=bt.book_id INNER JOIN users u ON u.id=bt.user_id WHERE bt.id=:id',['id'=>$id]);if(!$row)throw new ApiException(404,'Không tìm thấy phiếu mượn.');return $row; }
    private function lockOne(string $sql,array $params):?array{$s=$this->db->prepare($sql);$s->execute($params);$r=$s->fetch();return $r===false?null:$r;}
    private function bind(PDOStatement $s,array $params):void{foreach($params as $k=>$v)$s->bindValue(':'.$k,$v,PDO::PARAM_STR);}
}
