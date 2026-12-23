<?php
declare(strict_types=1);

final class BookModel
{
    public function __construct(private PDO $db) {}

    public function search(array $query): array
    {
        $where = [];
        $params = [];
        $keyword = trim((string) ($query['q'] ?? ''));
        if ($keyword !== '') {
            if (mb_strlen($keyword, 'UTF-8') > 100) throw new ApiException(422, 'Từ khóa quá dài.', ['q' => 'Tối đa 100 ký tự.']);
            $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword) . '%';
            $where[] = '(b.name LIKE :q_name ESCAPE \'!\' OR b.author LIKE :q_author ESCAPE \'!\' OR b.isbn LIKE :q_isbn ESCAPE \'!\' OR c.name LIKE :q_category ESCAPE \'!\')';
            foreach (['q_name', 'q_author', 'q_isbn', 'q_category'] as $key) $params[$key] = $pattern;
        }
        if (($query['category_id'] ?? '') !== '') {
            $categoryId = positive_integer($query['category_id'], 'category_id');
            $where[] = 'b.category_id = :category_id'; $params['category_id'] = $categoryId;
        }
        if (($query['book_id'] ?? '') !== '') {
            $bookId = positive_integer($query['book_id'], 'book_id');
            $where[] = 'b.id = :book_id'; $params['book_id'] = $bookId;
        }
        if (($query['availability'] ?? '') !== '') {
            if (!in_array((string) $query['availability'], ['available', 'borrowed', 'all'], true)) {
                throw new ApiException(422, 'Bộ lọc tồn kho không hợp lệ.', ['availability' => 'Chọn available, borrowed hoặc all.']);
            }
            if ($query['availability'] === 'available') $where[] = 'b.quantity - COALESCE(opened.open_count, 0) > 0';
            if ($query['availability'] === 'borrowed') $where[] = 'COALESCE(opened.open_count, 0) > 0';
        }
        $paging = pagination_params(array_merge(['per_page' => 10], $query));
        if (!in_array($paging['per_page'], [10, 20], true)) throw new ApiException(422, 'Chỉ hỗ trợ 10 hoặc 20 dòng/trang.');
        $filter = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $joins = ' FROM books b INNER JOIN categories c ON c.id = b.category_id
                   LEFT JOIN (SELECT book_id, COUNT(*) AS open_count, MIN(return_plan_date) AS next_available_date FROM book_transactions WHERE return_actual_date IS NULL GROUP BY book_id) opened ON opened.book_id = b.id';
        $count = $this->db->prepare('SELECT COUNT(*)' . $joins . $filter);
        $this->bind($count, $params); $count->execute(); $total = (int) $count->fetchColumn();
        $stmt = $this->db->prepare('SELECT b.id, b.category_id, c.code AS category_code, c.name AS category_name,
                    b.isbn, b.name, b.author, b.publisher, b.publish_year, b.shelf, b.quantity, b.cover, b.description,
                    COALESCE(opened.open_count, 0) AS borrowed_count,
                    GREATEST(b.quantity - COALESCE(opened.open_count, 0), 0) AS available_count,
                    CASE WHEN b.quantity - COALESCE(opened.open_count, 0) > 0 THEN NULL ELSE opened.next_available_date END AS next_available_date
                    ' . $joins . $filter . ' ORDER BY b.id DESC LIMIT :limit OFFSET :offset');
        $this->bind($stmt, $params); $stmt->bindValue(':limit', $paging['per_page'], PDO::PARAM_INT); $stmt->bindValue(':offset', $paging['offset'], PDO::PARAM_INT); $stmt->execute();
        return ['items' => array_map([$this, 'normalize'], $stmt->fetchAll()), 'pagination' => [
            'page' => (int) $paging['page'], 'per_page' => (int) $paging['per_page'], 'total' => $total,
            'total_pages' => max(1, (int) ceil($total / $paging['per_page'])),
        ]];
    }

    public function find(int $id): ?array
    {
        $result = $this->search(['q' => '', 'page' => 1, 'per_page' => 20, 'book_id' => $id]);
        foreach ($result['items'] as $item) if ((int) $item['id'] === $id) return $item;
        return null;
    }

    public function categoryExists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM categories WHERE id = :id'); $stmt->execute(['id' => $id]); return $stmt->fetchColumn() !== false;
    }

    public function create(array $data): array
    {
        $stmt = $this->db->prepare('INSERT INTO books (category_id,isbn,name,author,publisher,publish_year,shelf,quantity,cover,description)
            VALUES (:category_id,:isbn,:name,:author,:publisher,:publish_year,:shelf,:quantity,:cover,:description)');
        $stmt->execute($data); return $this->find((int) $this->db->lastInsertId()) ?? $data;
    }

    public function update(int $id, array $data): ?array
    {
        $current = $this->find($id); if ($current === null) return null;
        if ((int) $data['quantity'] < (int) $current['borrowed_count']) throw new ApiException(409, 'Số lượng mới không được nhỏ hơn số đang mượn.', ['quantity' => 'Số đang mượn: ' . $current['borrowed_count']]);
        $stmt = $this->db->prepare('UPDATE books SET category_id=:category_id,isbn=:isbn,name=:name,author=:author,publisher=:publisher,publish_year=:publish_year,shelf=:shelf,quantity=:quantity,cover=:cover,description=:description WHERE id=:id');
        $data['id'] = $id; $stmt->execute($data); return $this->find($id);
    }

    public function delete(int $id): void
    {
        $current = $this->find($id); if ($current === null) throw new ApiException(404, 'Không tìm thấy sách.');
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM book_transactions WHERE book_id=:id'); $stmt->execute(['id' => $id]);
        if ((int) $stmt->fetchColumn() > 0) throw new ApiException(409, 'Sách đã có lịch sử mượn, không thể xóa.');
        $stmt = $this->db->prepare('DELETE FROM books WHERE id=:id'); $stmt->execute(['id' => $id]);
        delete_book_cover($current['cover'] ?? null);
    }

    private function bind(PDOStatement $statement, array $params): void
    { foreach ($params as $key => $value) $statement->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR); }

    private function normalize(array $row): array
    {
        foreach (['id','category_id','quantity','borrowed_count','available_count'] as $key) if (array_key_exists($key, $row)) $row[$key] = (int) $row[$key];
        if (array_key_exists('publish_year', $row) && $row['publish_year'] !== null) $row['publish_year'] = (int) $row['publish_year'];
        return $row;
    }
}
