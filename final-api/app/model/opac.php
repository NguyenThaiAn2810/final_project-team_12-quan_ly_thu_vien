<?php
declare(strict_types=1);

/**
 * Model cho màn hình No17 [User] Tra cứu sách công khai (OPAC — phần Bắt buộc).
 * Chỉ đọc; không yêu cầu đăng nhập; tính số sách còn lại và ngày dự kiến có lại từ book_transactions.
 */
final class OpacModel
{
    public function __construct(private PDO $db) {}

    public function listCategories(): array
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

    /**
     * Tìm kiếm sách công khai:
     * - category_id: lọc chính xác theo thể loại
     * - q: tìm gần đúng (prepared statement LIKE) theo tên sách, tác giả, ISBN, NXB
     * - availability: 'all' (mặc định) | 'available' (còn lại > 0, gồm cả sách mượn một phần) | 'out_of_stock' (còn lại = 0)
     * - only_available=1: tương thích tham số cũ, tương đương availability='available'
     * - Sắp sách mới nhập lên đầu (ORDER BY b.id DESC), phân trang 10 hoặc 20 dòng/trang.
     * - Khi hết sách (available_count = 0), expected_return_date = MIN(return_plan_date) các phiếu chưa trả.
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

        $availability = trim((string) ($query['availability'] ?? ''));
        if ($availability !== '') {
            if (!in_array($availability, ['all', 'available', 'out_of_stock'], true)) {
                throw new ApiException(422, 'Tham số lọc tình trạng không hợp lệ.', [
                    'availability' => 'Giá trị hợp lệ là all, available hoặc out_of_stock.',
                ]);
            }
            if ($availability === 'available') {
                $where[] = 'b.quantity > COALESCE(opened.open_count, 0)';
            } elseif ($availability === 'out_of_stock') {
                $where[] = 'b.quantity <= COALESCE(opened.open_count, 0)';
            }
        } else {
            $onlyAvailableRaw = $query['only_available'] ?? '';
            if ($onlyAvailableRaw !== '' && $onlyAvailableRaw !== '0' && $onlyAvailableRaw !== 0 && $onlyAvailableRaw !== false) {
                if (!in_array((string) $onlyAvailableRaw, ['1', 'true'], true)) {
                    throw new ApiException(422, 'Tham số lọc sách còn không hợp lệ.', [
                        'only_available' => 'Giá trị hợp lệ là 0 hoặc 1.',
                    ]);
                }
                $where[] = 'b.quantity > COALESCE(opened.open_count, 0)';
            }
        }

        $paging = pagination_params(array_merge(['per_page' => 10], $query));
        if (!in_array($paging['per_page'], [10, 20], true)) {
            throw new ApiException(422, 'Số dòng mỗi trang không hợp lệ.', [
                'per_page' => 'Chỉ hỗ trợ 10 hoặc 20 dòng/trang.',
            ]);
        }

        $filter = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $joins = $this->baseJoins();

        $countStmt = $this->db->prepare('SELECT COUNT(*)' . $joins . $filter);
        $this->bind($countStmt, $params);
        $countStmt->execute();
        $total = (int) $countStmt->fetchColumn();

        $sql = $this->publicSelect()
            . $joins . $filter
            . ' ORDER BY b.id DESC LIMIT :limit OFFSET :offset';

        $stmt = $this->db->prepare($sql);
        $this->bind($stmt, $params);
        $stmt->bindValue(':limit', (int) $paging['per_page'], PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int) $paging['offset'], PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => array_map([$this, 'normalize'], $stmt->fetchAll()),
            'categories' => $this->listCategories(),
            'pagination' => [
                'page' => (int) $paging['page'],
                'per_page' => (int) $paging['per_page'],
                'total' => $total,
                'total_pages' => max(1, (int) ceil($total / $paging['per_page'])),
            ],
        ];
    }

    /**
     * Trả thông tin chi tiết công khai của một đầu sách (chỉ gồm các trường được phép công khai).
     */
    public function findPublic(int $id): ?array
    {
        $sql = $this->publicSelect()
            . $this->baseJoins()
            . ' WHERE b.id = :id LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row === false ? null : $this->normalize($row);
    }

    private function publicSelect(): string
    {
        return 'SELECT b.id, b.category_id, c.code AS category_code, c.name AS category_name,
                       b.isbn, b.name, b.author, b.publisher, b.publish_year, b.shelf,
                       b.quantity, b.cover, b.description,
                       COALESCE(opened.open_count, 0) AS borrowed_count,
                       CASE
                           WHEN b.quantity > COALESCE(opened.open_count, 0)
                           THEN b.quantity - COALESCE(opened.open_count, 0)
                           ELSE 0
                       END AS available_count,
                       opened.earliest_return_date';
    }

    private function baseJoins(): string
    {
        return ' FROM books b
                 INNER JOIN categories c ON c.id = b.category_id
                 LEFT JOIN (
                     SELECT book_id, COUNT(*) AS open_count, MIN(return_plan_date) AS earliest_return_date
                     FROM book_transactions
                     WHERE return_actual_date IS NULL
                     GROUP BY book_id
                 ) opened ON opened.book_id = b.id';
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

        $earliest = $row['earliest_return_date'] ?? null;
        unset($row['earliest_return_date']);
        $row['expected_return_date'] = $row['available_count'] > 0 ? null : ($earliest !== null ? (string) $earliest : null);

        return $row;
    }
}
