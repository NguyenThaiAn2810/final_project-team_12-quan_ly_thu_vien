<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/opac.php';

/**
 * Endpoint công khai cho màn hình No17 [User] Tra cứu sách (OPAC — phần Bắt buộc).
 * Xem được cả khi chưa đăng nhập; chỉ hỗ trợ GET (chỉ đọc).
 */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['GET']);

    $model = new OpacModel(db());
    if (isset($_GET['id']) && $_GET['id'] !== '') {
        $book = $model->findPublic(positive_integer($_GET['id'], 'id'));
        if ($book === null) {
            throw new ApiException(404, 'Không tìm thấy sách.');
        }
        json_response(true, 'Tải chi tiết sách thành công.', $book);
    }

    json_response(true, 'Tải danh mục tra cứu sách thành công.', $model->search($_GET));
}
