<?php
declare(strict_types=1);

class ReaderModel
{
    public function __construct(private PDO $connection) {}

    public function search(array $query): array
    {
        $clauses = []; $params = [];
        foreach (['type' => ['1','2'], 'status' => ['0','1','2'], 'reset_requested' => ['1']] as $key => $allowed) {
            $value = $query[$key] ?? '';
            if ($value === '') continue;
            if (!is_string($value) || !in_array($value, $allowed, true)) throw new ApiException(422, 'Bộ lọc không hợp lệ.', [$key => 'Giá trị không hợp lệ.']);
            $clauses[] = "$key = :$key"; $params[$key] = (int)$value;
        }
        $keyword = search_keyword($query);
        if ($keyword !== '') {
            $clauses[] = "(name LIKE :q1 ESCAPE '!' OR email LIKE :q2 ESCAPE '!' OR user_code LIKE :q3 ESCAPE '!' OR description LIKE :q4 ESCAPE '!')";
            $pattern = '%' . strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            for ($i=1; $i<=4; $i++) $params['q'.$i] = $pattern;
        }
        $paging = pagination_params(array_merge(['per_page'=>10], $query));
        if (!in_array($paging['per_page'], [10,20], true)) throw new ApiException(422, 'Chỉ hỗ trợ 10 hoặc 20 dòng/trang.');
        $where = $clauses ? ' WHERE '.implode(' AND ', $clauses) : '';
        $stmt = $this->connection->prepare('SELECT COUNT(*) FROM users'.$where); $stmt->execute($params); $total = (int)$stmt->fetchColumn();
        $stmt = $this->connection->prepare('SELECT id, name, email, type, status, user_code, avatar, reset_requested, last_login, created FROM users'.$where.' ORDER BY id DESC LIMIT :limit OFFSET :offset');
        foreach ($params as $key=>$value) $stmt->bindValue(':'.$key, $value, is_int($value)?PDO::PARAM_INT:PDO::PARAM_STR);
        $stmt->bindValue(':limit', $paging['per_page'], PDO::PARAM_INT); $stmt->bindValue(':offset', $paging['offset'], PDO::PARAM_INT); $stmt->execute();
        return ['items'=>$stmt->fetchAll(), 'pagination'=>['page'=>$paging['page'],'per_page'=>$paging['per_page'],'total'=>$total,'total_pages'=>max(1,(int)ceil($total/$paging['per_page']))]];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->connection->prepare(
            'SELECT id, type, name, user_code, avatar, description, email, status, last_login, created
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }
        $row['id'] = (int) $row['id'];
        $row['type'] = (int) $row['type'];
        $row['status'] = (int) $row['status'];
        return $row;
    }

    public function assertUnique(array $values, ?int $excludeId = null): void
    {
        $errors = [];
        foreach (['email' => 'Email đã được đăng ký.', 'user_code' => 'ID đã tồn tại.'] as $key => $message) {
            $sql = "SELECT id FROM users WHERE $key = :value";
            $params = ['value' => $values[$key]];
            if ($excludeId !== null) {
                $sql .= ' AND id <> :exclude_id';
                $params['exclude_id'] = $excludeId;
            }
            $sql .= ' LIMIT 1';
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            if ($stmt->fetch()) {
                $errors[$key] = $message;
            }
        }
        if ($errors) {
            throw new ApiException(422, 'Vui lòng kiểm tra thông tin bạn đọc.', $errors);
        }
    }

    public function create(array $values, array $avatar): void
    {
        $this->assertUnique($values);
        $name = store_reader_avatar($avatar);
        try {
            $stmt = $this->connection->prepare('INSERT INTO users (name,email,type,user_code,description,password,avatar,status) VALUES (:name,:email,:type,:user_code,:description,:password,:avatar,1)');
            $stmt->execute(['name'=>$values['name'],'email'=>$values['email'],'type'=>$values['type'],'user_code'=>$values['user_code'], 'description'=>$values['description'],'password'=>password_hash($values['password'], PASSWORD_ARGON2ID),'avatar'=>$name]);
        } catch (Throwable $error) {
            delete_registration_avatar($name);
            if ($error instanceof PDOException && ($error->errorInfo[1] ?? null) === 1062) {
                $this->assertUnique($values);
            }
            throw $error;
        }
    }

    public function update(int $id, array $values, ?array $avatar): array
    {
        $newAvatar = null;
        $this->connection->beginTransaction();
        try {
            $stmt = $this->connection->prepare('SELECT id, avatar FROM users WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            $old = $stmt->fetch();
            if (!$old) {
                throw new ApiException(404, 'Không tìm thấy bạn đọc.');
            }

            $this->assertUnique($values, $id);
            $newAvatar = store_reader_avatar($avatar);

            $params = [
                'name' => $values['name'],
                'email' => $values['email'],
                'type' => $values['type'],
                'user_code' => $values['user_code'],
                'description' => $values['description'],
                'avatar' => $newAvatar ?? $old['avatar'],
                'id' => $id,
            ];

            if (($values['password'] ?? null) !== null) {
                $sql = 'UPDATE users
                        SET name = :name, email = :email, type = :type, user_code = :user_code,
                            description = :description, avatar = :avatar,
                            password = :password, auth_version = auth_version + 1
                        WHERE id = :id';
                $params['password'] = password_hash($values['password'], PASSWORD_ARGON2ID);
            } else {
                $sql = 'UPDATE users
                        SET name = :name, email = :email, type = :type, user_code = :user_code,
                            description = :description, avatar = :avatar
                        WHERE id = :id';
            }

            $updateStmt = $this->connection->prepare($sql);
            $updateStmt->execute($params);
            $this->connection->commit();
        } catch (Throwable $error) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }
            delete_registration_avatar($newAvatar);
            if ($error instanceof PDOException && $error->getCode() === '23000') {
                throw new ApiException(422, 'Email hoặc mã đã tồn tại.', ['email' => 'Kiểm tra email và mã người dùng.']);
            }
            throw $error;
        }

        if ($newAvatar !== null && !empty($old['avatar']) && $old['avatar'] !== $newAvatar) {
            delete_registration_avatar((string) $old['avatar']);
        }

        return $this->find($id) ?? [];
    }

    public function changeStatus(int $id, bool $lock): void
    {
        $stmt = $this->connection->prepare('UPDATE users SET status=:next,auth_version=auth_version+1 WHERE id=:id AND status=:previous');
        $stmt->execute(['next'=>$lock?2:1,'previous'=>$lock?1:2,'id'=>$id]);
        if ($stmt->rowCount() !== 1) throw new ApiException(409, 'Trạng thái đã thay đổi hoặc tài khoản chưa kích hoạt. Vui lòng tải lại.');
    }

    public function delete(int $id): void
    {
        $this->connection->beginTransaction();
        try {
            $stmt = $this->connection->prepare('SELECT avatar FROM users WHERE id=? FOR UPDATE'); $stmt->execute([$id]); $user=$stmt->fetch();
            if (!$user) throw new ApiException(404, 'Không tìm thấy bạn đọc.');
            $stmt=$this->connection->prepare('SELECT return_actual_date FROM book_transactions WHERE user_id=?'); $stmt->execute([$id]); $history=$stmt->fetchAll();
            if ($history) {
                $open = array_filter($history, fn($row)=>$row['return_actual_date']===null);
                throw new ApiException(409, $open?'Người dùng đang mượn sách, không thể xóa. Hãy khóa tài khoản.':'Người dùng đã có lịch sử mượn, chỉ được khóa để giữ lịch sử.');
            }
            $stmt=$this->connection->prepare('DELETE FROM users WHERE id=?'); $stmt->execute([$id]);
            $this->connection->commit();
        } catch (Throwable $error) {
            if ($this->connection->inTransaction()) $this->connection->rollBack();
            if ($error instanceof PDOException && $error->getCode()==='23000') throw new ApiException(409,'Người dùng có dữ liệu liên quan, hãy khóa tài khoản.');
            throw $error;
        }
        delete_registration_avatar($user['avatar']);
    }

    public function requestPasswordReset(string $email): void
    {
        $stmt=$this->connection->prepare('UPDATE users SET reset_requested=1, reset_requested_at=NOW() WHERE email=? AND status=1'); $stmt->execute([$email]);
    }

    public function resetPassword(int $id): string
    {
        $groups=['ABCDEFGHJKLMNPQRSTUVWXYZ','abcdefghijkmnopqrstuvwxyz','23456789'];
        $chars=[];
        foreach($groups as $group) $chars[]=$group[random_int(0,strlen($group)-1)];
        $all=implode('',$groups);
        while(count($chars)<10) $chars[]=$all[random_int(0,strlen($all)-1)];
        for($i=count($chars)-1;$i>0;$i--) { $j=random_int(0,$i); [$chars[$i],$chars[$j]]=[$chars[$j],$chars[$i]]; }
        $password=implode('',$chars);
        $this->connection->beginTransaction();
        try {
            $stmt=$this->connection->prepare('SELECT name,email FROM users WHERE id=? AND reset_requested=1 AND status=1 FOR UPDATE'); $stmt->execute([$id]); $user=$stmt->fetch();
            if (!$user) throw new ApiException(409,'Yêu cầu đã được xử lý hoặc tài khoản không hoạt động.');
            $stmt=$this->connection->prepare('UPDATE users SET password=?,auth_version=auth_version+1,reset_requested=0,reset_requested_at=NULL WHERE id=? AND reset_requested=1'); $stmt->execute([password_hash($password,PASSWORD_ARGON2ID),$id]);
            try { send_reset_email($user['email'],$user['name'],$password); }
            catch(Throwable $error) { error_log('Không gửi được email reset: '.get_class($error)); throw new ApiException(503,'Không gửi được email, vui lòng thử lại.'); }
            $this->connection->commit();
            return $user['email'];
        } catch(Throwable $error) { if($this->connection->inTransaction()) $this->connection->rollBack(); throw $error; }
    }

    public function profile(int $id): array
    {
        $stmt=$this->connection->prepare('SELECT id,email,user_code,type,name,avatar FROM users WHERE id=? AND status=1'); $stmt->execute([$id]);
        $user=$stmt->fetch(); if(!$user) throw new ApiException(401,'Phiên không còn hợp lệ.'); return $user;
    }

    public function updateProfile(int $id, string $name, ?array $avatar): void
    {
        $new = null;
        $this->connection->beginTransaction();
        try {
            $stmt=$this->connection->prepare('SELECT avatar FROM users WHERE id=? AND status=1 FOR UPDATE'); $stmt->execute([$id]); $old=$stmt->fetch();
            if(!$old) throw new ApiException(401,'Phiên không còn hợp lệ.');
            $new = store_reader_avatar($avatar);
            $stmt=$this->connection->prepare('UPDATE users SET name=:name,avatar=:avatar WHERE id=:id');
            $stmt->execute(['name'=>$name,'avatar'=>$new??$old['avatar'],'id'=>$id]); $this->connection->commit();
        } catch(Throwable $error) { if($this->connection->inTransaction()) $this->connection->rollBack(); delete_registration_avatar($new); throw $error; }
        if($new) delete_registration_avatar($old['avatar']);
    }

    public function changePassword(int $id, string $current, string $password): void
    {
        $this->connection->beginTransaction();
        try {
            $stmt=$this->connection->prepare('SELECT password,auth_version FROM users WHERE id=? AND status=1 FOR UPDATE'); $stmt->execute([$id]); $row=$stmt->fetch();
            if(!$row) throw new ApiException(401,'Phiên không còn hợp lệ.');
            $hash=$row['password'];
            if(!verify_reader_password($current,$hash)) throw new ApiException(422,'Vui lòng kiểm tra mật khẩu.',['current_password'=>'Mật khẩu hiện tại không đúng.']);
            if(verify_reader_password($password,$hash)) throw new ApiException(422,'Vui lòng chọn mật khẩu mới.',['password'=>'Mật khẩu mới phải khác mật khẩu hiện tại.']);
            if(!session_regenerate_id(true)) throw new ApiException(500,'Không thể cập nhật phiên.');
            $stmt=$this->connection->prepare('UPDATE users SET password=?,auth_version=auth_version+1 WHERE id=?'); $stmt->execute([password_hash($password,PASSWORD_ARGON2ID),$id]); $this->connection->commit();
            $_SESSION['user_auth_version']=(int)$row['auth_version']+1;
            $_SESSION['csrf_token']=bin2hex(random_bytes(32));
        } catch(Throwable $error) { if($this->connection->inTransaction()) $this->connection->rollBack(); throw $error; }
    }
}
