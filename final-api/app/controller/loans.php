<?php
declare(strict_types=1);
require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/loan.php';

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET','POST']);
    $action = is_string($_GET['action'] ?? null) ? ($_GET['action'] ?? '') : '';
    if ($method === 'GET') {
        $admin = require_admin();
        json_response(true, 'Tải sổ cái mượn trả thành công.', (new LoanModel(db()))->ledger($_GET));
    }
    auth_require_csrf();
    $model = new LoanModel(db());
    if ($action === 'renew' && auth_current_admin() === null) {
        $user = require_user(); $userId = $user['id']; $adminId = null;
    } else {
        $admin = require_admin(); $userId = null; $adminId = (int) $admin['id'];
    }
    $body = read_json_body();
    if ($action === 'borrow') {
        $bookId = positive_integer($body['book_id'] ?? null, 'book_id');
        $readerId = positive_integer($body['user_id'] ?? null, 'user_id');
        json_response(true, 'Đã lập phiếu mượn.', $model->borrow($bookId, $readerId, $adminId, isset($body['description']) && is_string($body['description']) ? trim($body['description']) : null), 201);
    }
    $id = positive_integer($body['id'] ?? ($_GET['id'] ?? null), 'id');
    if ($action === 'return') json_response(true, 'Đã trả sách thành công.', $model->returnBook($id, $adminId));
    if ($action === 'renew') json_response(true, 'Đã gia hạn phiếu mượn.', $model->renew($id, $userId, $adminId));
    throw new ApiException(400, 'Thao tác không hợp lệ.');
}
