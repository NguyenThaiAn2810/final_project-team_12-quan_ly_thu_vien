<?php
declare(strict_types=1);

final class BookModel
{
    public function __construct(private PDO $db) {}

    /**
     * No5: Tìm kiếm kho sách (JOIN categories, đếm phiếu chưa trả return_actual_date IS NULL).
     * Bộ lọc: category_id (=), q (LIKE name/author/isbn/publisher), statuses/availability (available/out_of_stock).
     * Sắp xếp giảm dần theo books.id, phân trang 10 hoặc 20 dòng/trang.
     */
    public function search(array $query): array
    {
        $where = [];
        $params = [];

        $keyword = trim((string) ($query['q'] ?? ''));
        if ($keyword !== '') {
            if (!mb_check_encoding($keyword, 'UTF-8') || mb_strlen($keyword, 'UTF-8') > 100) {
                throw new ApiException(422, 'Từ khóa quá dài.', ['q' => 'Tối đa 100 ký tự.']);
            }
            $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword) . '%';
            $where[] = "(b.name LIKE :q_name ESCAPE '!' OR b.author LIKE :q_author ESCAPE '!' OR b.isbn LIKE :q_isbn ESCAPE '!' OR b.publisher LIKE :q_publisher ESCAPE '!')";
            foreach (['q_name', 'q_author', 'q_isbn', 'q_publisher'] as $key) {
                $params[$key] = $pattern;
            }
        }

        if (($query['category_id'] ?? '') !== '') {
            $categoryId = positive_integer($query['category_id'], 'category_id');
            $where[] = 'b.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }

        if (($query['book_id'] ?? '') !== '') {
            $bookId = positive_integer($query['book_id'], 'book_id');
            $where[] = 'b.id = :book_id';
            $params['book_id'] = $bookId;
        }

        // Lọc tình trạng (hỗ trợ chọn nhiều statuses=available,out_of_stock theo No5 và tương thích availability cũ)
        $statuses = $this->parseStatuses($query);
        if ($statuses !== []) {
            $hasAvailable = in_array('available', $statuses, true);
            $hasOut = in_array('out_of_stock', $statuses, true);
            if ($hasAvailable && !$hasOut) {
                $where[] = '(b.quantity - COALESCE(opened.open_count, 0)) > 0';
            } elseif ($hasOut && !$hasAvailable) {
                $where[] = '(b.quantity - COALESCE(opened.open_count, 0)) <= 0';
            }
        } elseif (($query['availability'] ?? '') !== '') {
            $availability = (string) $query['availability'];
            if (!in_array($availability, ['available', 'out_of_stock', 'borrowed', 'all'], true)) {
                throw new ApiException(422, 'Bộ lọc tồn kho không hợp lệ.', [
                    'availability' => 'Chọn available, out_of_stock, borrowed hoặc all.',
                ]);
            }
            if ($availability === 'available') {
                $where[] = '(b.quantity - COALESCE(opened.open_count, 0)) > 0';
            } elseif ($availability === 'out_of_stock') {
                $where[] = '(b.quantity - COALESCE(opened.open_count, 0)) <= 0';
            } elseif ($availability === 'borrowed') {
                $where[] = 'COALESCE(opened.open_count, 0) > 0';
            }
        }

        $paging = pagination_params(array_merge(['per_page' => 10], $query));
        if (!in_array($paging['per_page'], [10, 20], true)) {
            throw new ApiException(422, 'Số dòng mỗi trang không hợp lệ.', [
                'per_page' => 'Chỉ hỗ trợ 10 hoặc 20 dòng/trang.',
            ]);
        }

        $filter = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $joins = ' FROM books b
                   INNER JOIN categories c ON c.id = b.category_id
                   LEFT JOIN (
                       SELECT book_id, COUNT(*) AS open_count
                       FROM book_transactions
                       WHERE return_actual_date IS NULL
                       GROUP BY book_id
                   ) opened ON opened.book_id = b.id';

        $count = $this->db->prepare('SELECT COUNT(*)' . $joins . $filter);
        $this->bind($count, $params);
        $count->execute();
        $total = (int) $count->fetchColumn();

        $sql = 'SELECT b.id, b.category_id, c.code AS category_code, c.name AS category_name,
                       b.isbn, b.name, b.author, b.publisher, b.publish_year, b.shelf,
                       b.quantity, b.cover, b.description,
                       COALESCE(opened.open_count, 0) AS borrowed_count,
                       CASE
                           WHEN b.quantity > COALESCE(opened.open_count, 0)
                           THEN b.quantity - COALESCE(opened.open_count, 0)
                           ELSE 0
                       END AS available_count'
            . $joins . $filter
            . ' ORDER BY b.id DESC LIMIT :limit OFFSET :offset';

        $stmt = $this->db->prepare($sql);
        $this->bind($stmt, $params);
        $stmt->bindValue(':limit', (int) $paging['per_page'], PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int) $paging['offset'], PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => array_map([$this, 'normalize'], $stmt->fetchAll()),
            'pagination' => [
                'page' => (int) $paging['page'],
                'per_page' => (int) $paging['per_page'],
                'total' => $total,
                'total_pages' => max(1, (int) ceil($total / $paging['per_page'])),
            ],
        ];
    }

    public function find(int $id): ?array
    {
        $sql = 'SELECT b.id, b.category_id, c.code AS category_code, c.name AS category_name,
                       b.isbn, b.name, b.author, b.publisher, b.publish_year, b.shelf,
                       b.quantity, b.cover, b.description,
                       COALESCE(opened.open_count, 0) AS borrowed_count,
                       CASE
                           WHEN b.quantity > COALESCE(opened.open_count, 0)
                           THEN b.quantity - COALESCE(opened.open_count, 0)
                           ELSE 0
                       END AS available_count
                FROM books b
                INNER JOIN categories c ON c.id = b.category_id
                LEFT JOIN (
                    SELECT book_id, COUNT(*) AS open_count
                    FROM book_transactions
                    WHERE return_actual_date IS NULL
                    GROUP BY book_id
                ) opened ON opened.book_id = b.id
                WHERE b.id = :id
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $this->normalize($row);
    }

    public function categoryExists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM categories WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetchColumn() !== false;
    }

    public function existsByIsbn(string $isbn, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM books WHERE isbn = :isbn';
        $params = ['isbn' => $isbn];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }
        $sql .= ' LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    public function create(array $data): array
    {
        $stmt = $this->db->prepare(
            'INSERT INTO books (category_id, isbn, name, author, publisher, publish_year, shelf, quantity, cover, description)
             VALUES (:category_id, :isbn, :name, :author, :publisher, :publish_year, :shelf, :quantity, :cover, :description)'
        );
        $stmt->execute($data);
        $newId = (int) $this->db->lastInsertId();
        return $this->find($newId) ?? $data;
    }

    public function update(int $id, array $data): ?array
    {
        $current = $this->find($id);
        if ($current === null) {
            return null;
        }
        if ((int) $data['quantity'] < (int) $current['borrowed_count']) {
            $borrowed = (int) $current['borrowed_count'];
            $msg = sprintf('Đang có %d cuốn được mượn, số lượng không được nhỏ hơn %d.', $borrowed, $borrowed);
            throw new ApiException(409, $msg, ['quantity' => $msg]);
        }
        $stmt = $this->db->prepare(
            'UPDATE books
             SET category_id = :category_id, isbn = :isbn, name = :name, author = :author,
                 publisher = :publisher, publish_year = :publish_year, shelf = :shelf,
                 quantity = :quantity, cover = :cover, description = :description
             WHERE id = :id'
        );
        $data['id'] = $id;
        $stmt->execute($data);
        return $this->find($id);
    }

    public function delete(int $id): void
    {
        $current = $this->find($id);
        if ($current === null) {
            throw new ApiException(404, 'Không tìm thấy sách.');
        }

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM book_transactions WHERE book_id = :id');
        $stmt->execute(['id' => $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            throw new ApiException(409, 'Sách đã có lịch sử mượn, không thể xóa.');
        }

        try {
            $del = $this->db->prepare('DELETE FROM books WHERE id = :id');
            $del->execute(['id' => $id]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                throw new ApiException(409, 'Sách đã có lịch sử mượn, không thể xóa.');
            }
            throw $exception;
        }

        if (function_exists('delete_uploaded_image')) {
            delete_uploaded_image('cover', $current['cover'] ?? null);
        } elseif (function_exists('delete_book_cover')) {
            delete_book_cover($current['cover'] ?? null);
        }
    }

    private function parseStatuses(array $query): array
    {
        $raw = $query['statuses'] ?? null;
        if ($raw === null || $raw === '' || $raw === []) {
            return [];
        }

        $tokens = is_array($raw)
            ? $raw
            : array_filter(array_map('trim', explode(',', (string) $raw)), static fn(string $v): bool => $v !== '');

        $normalized = [];
        foreach ($tokens as $token) {
            if (!is_string($token) || !in_array($token, ['available', 'out_of_stock'], true)) {
                throw new ApiException(422, 'Bộ lọc tình trạng không hợp lệ.', [
                    'statuses' => 'Chỉ hỗ trợ giá trị available và out_of_stock.',
                ]);
            }
            $normalized[] = $token;
        }

        return array_values(array_unique($normalized));
    }

    private function bind(PDOStatement $statement, array $params): void
    {
        foreach ($params as $key => $value) {
            $statement->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
    }

    private function normalize(array $row): array
    {
        foreach (['id', 'category_id', 'quantity', 'borrowed_count', 'available_count'] as $key) {
            if (array_key_exists($key, $row)) {
                $row[$key] = (int) $row[$key];
            }
        }
        if (array_key_exists('publish_year', $row) && $row['publish_year'] !== null) {
            $row['publish_year'] = (int) $row['publish_year'];
        }
        return $row;
    }
}
