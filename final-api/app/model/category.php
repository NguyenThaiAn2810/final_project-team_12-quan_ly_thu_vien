<?php
declare(strict_types=1);

/**
 * Model thao tác bảng categories (B phụ trách — No2, No3, No4).
 * Chỉ truy vấn CSDL qua PDO; không đọc $_GET/$_POST và không xuất JSON.
 */
class CategoryModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Tìm kiếm thể loại theo từ khóa gần đúng (code hoặc name), kèm số đầu sách (book_count).
     * Sắp xếp giảm dần theo ID bản ghi theo đặc tả No2.
     */
    public function search(string $keyword, array $pagination): array
    {
        $where = '';
        $pattern = '';

        if ($keyword !== '') {
            $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword) . '%';
            $where = " WHERE c.code LIKE :code ESCAPE '!' OR c.name LIKE :name ESCAPE '!'";
        }

        $countStmt = $this->db->prepare('SELECT COUNT(*) FROM categories c' . $where);
        if ($keyword !== '') {
            $countStmt->bindValue(':code', $pattern, PDO::PARAM_STR);
            $countStmt->bindValue(':name', $pattern, PDO::PARAM_STR);
        }
        $countStmt->execute();
        $total = (int) $countStmt->fetchColumn();

        $sql = 'SELECT c.id, c.code, c.name, c.sort_order, c.created, c.updated, '
            . 'COUNT(b.id) AS book_count '
            . 'FROM categories c '
            . 'LEFT JOIN books b ON b.category_id = c.id'
            . $where
            . ' GROUP BY c.id, c.code, c.name, c.sort_order, c.created, c.updated '
            . 'ORDER BY c.id DESC '
            . 'LIMIT :limit OFFSET :offset';

        $stmt = $this->db->prepare($sql);
        if ($keyword !== '') {
            $stmt->bindValue(':code', $pattern, PDO::PARAM_STR);
            $stmt->bindValue(':name', $pattern, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', (int) $pagination['per_page'], PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int) $pagination['offset'], PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => array_map([$this, 'normalize'], $stmt->fetchAll()),
            'pagination' => [
                'page' => (int) $pagination['page'],
                'per_page' => (int) $pagination['per_page'],
                'total' => $total,
                'total_pages' => max(1, (int) ceil($total / $pagination['per_page'])),
            ],
        ];
    }

    public function listOptions(): array
    {
        $stmt = $this->db->query(
            'SELECT id, code, name, sort_order FROM categories ORDER BY sort_order ASC, id ASC'
        );
        return array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'code' => (string) $row['code'],
                'name' => (string) $row['name'],
                'sort_order' => (int) $row['sort_order'],
            ];
        }, $stmt->fetchAll());
    }

    public function find(int $id): ?array
    {
        $sql = 'SELECT c.id, c.code, c.name, c.sort_order, c.created, c.updated, '
            . 'COUNT(b.id) AS book_count '
            . 'FROM categories c '
            . 'LEFT JOIN books b ON b.category_id = c.id '
            . 'WHERE c.id = :id '
            . 'GROUP BY c.id, c.code, c.name, c.sort_order, c.created, c.updated '
            . 'LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $this->normalize($row);
    }

    public function existsByCode(string $code, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM categories WHERE code = :code';
        $params = ['code' => $code];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }
        $sql .= ' LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    public function existsByName(string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM categories WHERE name = :name';
        $params = ['name' => $name];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }
        $sql .= ' LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    public function countBooks(int $categoryId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM books WHERE category_id = :id');
        $stmt->execute(['id' => $categoryId]);
        return (int) $stmt->fetchColumn();
    }

    public function create(array $data): array
    {
        $stmt = $this->db->prepare(
            'INSERT INTO categories (code, name, sort_order) VALUES (:code, :name, :sort_order)'
        );
        $stmt->execute([
            'code' => $data['code'],
            'name' => $data['name'],
            'sort_order' => $data['sort_order'],
        ]);

        $newId = (int) $this->db->lastInsertId();

        return $this->find($newId) ?? [
            'id' => $newId,
            'code' => $data['code'],
            'name' => $data['name'],
            'sort_order' => $data['sort_order'],
            'book_count' => 0,
        ];
    }

    public function update(int $id, array $data): ?array
    {
        $stmt = $this->db->prepare(
            'UPDATE categories SET code = :code, name = :name, sort_order = :sort_order WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'code' => $data['code'],
            'name' => $data['name'],
            'sort_order' => $data['sort_order'],
        ]);
        return $this->find($id);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    private function normalize(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $row['sort_order'] = (int) $row['sort_order'];
        $row['book_count'] = (int) ($row['book_count'] ?? 0);
        return $row;
    }
}
