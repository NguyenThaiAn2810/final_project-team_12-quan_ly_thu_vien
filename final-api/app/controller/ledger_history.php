<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/ledger_history.php';

function ledger_history_date(mixed $value, string $field): ?string
{
    if ($value === null || $value === '') return null;
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
        throw new ApiException(422, 'Ngày lọc không hợp lệ.', [$field => 'Dùng định dạng YYYY-MM-DD.']);
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if ($date === false || $date->format('Y-m-d') !== $value) {
        throw new ApiException(422, 'Ngày lọc không hợp lệ.', [$field => 'Ngày không tồn tại.']);
    }
    return $value;
}

function ledger_history_filters(array $query): array
{
    $keyword = $query['q'] ?? ($query['search'] ?? '');
    if (!is_string($keyword) || !mb_check_encoding($keyword, 'UTF-8') || mb_strlen($keyword, 'UTF-8') > 100) {
        throw new ApiException(422, 'Từ khóa không hợp lệ.', ['q' => 'Tối đa 100 ký tự UTF-8.']);
    }
    $keyword = trim($keyword);
    $today = new DateTimeImmutable('today');
    $from = ledger_history_date($query['from_date'] ?? ($query['from'] ?? null), 'from_date')
        ?? $today->modify('-12 months')->format('Y-m-d');
    $to = ledger_history_date($query['to_date'] ?? ($query['to'] ?? null), 'to_date')
        ?? $today->format('Y-m-d');
    if ($from !== null && $to !== null && $from > $to) {
        throw new ApiException(422, 'Khoảng ngày không hợp lệ.', ['date_range' => 'Ngày bắt đầu phải trước hoặc bằng ngày kết thúc.']);
    }

    $bookId = isset($query['book_id']) && $query['book_id'] !== ''
        ? positive_integer($query['book_id'], 'book_id') : null;
    $userId = isset($query['user_id']) && $query['user_id'] !== ''
        ? positive_integer($query['user_id'], 'user_id') : null;

    return [
        'keyword' => $keyword,
        'from_date' => $from,
        'to_date' => $to,
        'book_id' => $bookId,
        'user_id' => $userId,
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['GET']);
    require_admin();

    $mode = $_GET['mode'] ?? 'book';
    if (!is_string($mode) || !in_array($mode, ['book', 'user'], true)) {
        throw new ApiException(400, 'Mode phải là book hoặc user.', ['mode' => 'Chọn book hoặc user.']);
    }

    $pagination = pagination_params(array_merge(['per_page' => 10], $_GET));
    if (!in_array($pagination['per_page'], [10, 20], true)) {
        throw new ApiException(422, 'Số dòng mỗi trang không hợp lệ.', [
            'per_page' => 'Chỉ hỗ trợ 10 hoặc 20 dòng mỗi trang.',
        ]);
    }
    $filters = ledger_history_filters($_GET);
    $result = (new LedgerHistoryModel(db()))->summary($mode, $filters, $pagination);
    json_response(true, 'Tải lịch sử mượn thành công.', $result);
}
