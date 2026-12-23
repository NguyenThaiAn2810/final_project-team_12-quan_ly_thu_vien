<?php
declare(strict_types=1);

/**
 * Read-only summaries for No13. Every row is derived from book_transactions;
 * books and users are joined so the API never returns hard-coded history.
 */
final class LedgerHistoryModel
{
    public function __construct(private PDO $db) {}

    public function summary(string $mode, array $filters, array $pagination): array
    {
        $where = ['1 = 1'];
        $params = [];

        if ($filters['keyword'] !== '') {
            $keyword = '%' . $this->escapeLike($filters['keyword']) . '%';
            $where[] = "(b.name LIKE :keyword_book_name ESCAPE '!' OR b.isbn LIKE :keyword_isbn ESCAPE '!' OR u.name LIKE :keyword_user_name ESCAPE '!' OR u.user_code LIKE :keyword_user_code ESCAPE '!' OR u.email LIKE :keyword_email ESCAPE '!')";
            $params['keyword_book_name'] = $keyword;
            $params['keyword_isbn'] = $keyword;
            $params['keyword_user_name'] = $keyword;
            $params['keyword_user_code'] = $keyword;
            $params['keyword_email'] = $keyword;
        }
        if ($filters['book_id'] !== null) {
            $where[] = 'b.id = :book_id';
            $params['book_id'] = $filters['book_id'];
        }
        if ($filters['user_id'] !== null) {
            $where[] = 'u.id = :user_id';
            $params['user_id'] = $filters['user_id'];
        }
        if ($filters['from_date'] !== null) {
            $where[] = 'bt.borrowed_date >= :from_date';
            $params['from_date'] = $filters['from_date'];
        }
        if ($filters['to_date'] !== null) {
            $where[] = 'bt.borrowed_date <= :to_date';
            $params['to_date'] = $filters['to_date'];
        }

        $whereSql = implode(' AND ', $where);
        $groupId = $mode === 'book' ? 'b.id' : 'u.id';
        $count = $this->db->prepare(
            'SELECT COUNT(DISTINCT ' . $groupId . ')
             FROM book_transactions bt
             INNER JOIN books b ON b.id = bt.book_id
             INNER JOIN categories c ON c.id = b.category_id
             INNER JOIN users u ON u.id = bt.user_id
             WHERE ' . $whereSql
        );
        $this->bind($count, $params);
        $count->execute();
        $total = (int) $count->fetchColumn();

        if ($mode === 'book') {
            $select = 'b.id AS book_id, b.name AS book_name, b.isbn, c.name AS category_name';
            $group = 'b.id, b.name, b.isbn, c.name';
        } else {
            $select = 'u.id AS user_id, u.user_code, u.name AS user_name, u.type AS user_type';
            $group = 'u.id, u.user_code, u.name, u.type';
        }

        $sql = 'SELECT ' . $select . ',
                    COUNT(bt.id) AS loan_count,
                    SUM(CASE WHEN bt.return_actual_date IS NULL THEN 1 ELSE 0 END) AS active_count,
                    SUM(CASE WHEN bt.return_actual_date IS NOT NULL
                              AND bt.return_actual_date > bt.return_plan_date THEN 1 ELSE 0 END) AS late_return_count,
                    MAX(bt.borrowed_date) AS last_borrowed_date
                FROM book_transactions bt
                INNER JOIN books b ON b.id = bt.book_id
                INNER JOIN categories c ON c.id = b.category_id
                INNER JOIN users u ON u.id = bt.user_id
                WHERE ' . $whereSql . '
                GROUP BY ' . $group . '
                ORDER BY loan_count DESC, last_borrowed_date DESC, ' . $groupId . ' DESC
                LIMIT :limit OFFSET :offset';
        $stmt = $this->db->prepare($sql);
        $this->bind($stmt, $params);
        $stmt->bindValue(':limit', (int) $pagination['per_page'], PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int) $pagination['offset'], PDO::PARAM_INT);
        $stmt->execute();

        $items = array_map(function (array $row) use ($mode): array {
            foreach (['loan_count', 'active_count', 'late_return_count'] as $field) {
                $row[$field] = (int) $row[$field];
            }
            if ($mode === 'book') {
                $row['book_id'] = (int) $row['book_id'];
            } else {
                $row['user_id'] = (int) $row['user_id'];
                $row['user_type'] = (int) $row['user_type'];
            }
            return $row;
        }, $stmt->fetchAll());

        return [
            'items' => $items,
            'pagination' => [
                'page' => (int) $pagination['page'],
                'per_page' => (int) $pagination['per_page'],
                'total' => $total,
                'total_pages' => max(1, (int) ceil($total / $pagination['per_page'])),
            ],
        ];
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }

    private function bind(PDOStatement $statement, array $params): void
    {
        foreach ($params as $name => $value) {
            $statement->bindValue(':' . $name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
    }
}
