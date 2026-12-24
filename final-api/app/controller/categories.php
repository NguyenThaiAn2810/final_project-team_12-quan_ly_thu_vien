<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/category.php';

/**
 * Validate dữ liệu thể loại phía server theo đúng đặc tả No3 (và tái sử dụng cho No4).
 */
function validate_category_input(array $input, CategoryModel $model, ?int $excludeId = null): array
{
    $errors = [];
    $duplicateErrors = [];

    // 1. Mã thể loại: bắt buộc, tối đa 10 ký tự, chữ in hoa & số, không trùng
    $rawCode = $input['code'] ?? '';
    $code = is_string($rawCode) ? trim($rawCode) : '';
    if (!is_string($rawCode) || $code === '') {
        $errors['code'] = 'Hãy nhập mã thể loại.';
    } elseif (mb_strlen($code, 'UTF-8') > 10) {
        $errors['code'] = 'Không nhập quá 10 ký tự.';
    } elseif (!preg_match('/^[A-Z0-9]+$/', $code)) {
        $errors['code'] = 'Mã chỉ gồm chữ in hoa và số.';
    } elseif ($model->existsByCode($code, $excludeId)) {
        $duplicateErrors['code'] = 'Mã thể loại đã tồn tại.';
    }

    // 2. Tên thể loại: bắt buộc, tối đa 50 ký tự, không trùng
    $rawName = $input['name'] ?? '';
    $name = is_string($rawName) ? trim($rawName) : '';
    if (!is_string($rawName) || $name === '') {
        $errors['name'] = 'Hãy nhập tên thể loại.';
    } elseif (mb_strlen($name, 'UTF-8') > 50) {
        $errors['name'] = 'Không nhập quá 50 ký tự.';
    } elseif ($model->existsByName($name, $excludeId)) {
        $duplicateErrors['name'] = 'Tên thể loại đã tồn tại.';
    }

    // 3. Thứ tự hiển thị: bắt buộc, số nguyên 0–999
    $rawSort = $input['sort_order'] ?? '';
    $sortOrder = null;
    if (is_int($rawSort)) {
        $sortOrder = $rawSort;
    } elseif (is_string($rawSort)) {
        $trimmedSort = trim($rawSort);
        if ($trimmedSort === '') {
            $errors['sort_order'] = 'Hãy nhập thứ tự.';
        } elseif (!preg_match('/^\d+$/', $trimmedSort)) {
            $errors['sort_order'] = 'Thứ tự phải là số nguyên từ 0 đến 999.';
        } else {
            $sortOrder = (int) $trimmedSort;
        }
    } else {
        $errors['sort_order'] = 'Thứ tự phải là số nguyên từ 0 đến 999.';
    }

    if (!isset($errors['sort_order']) && ($sortOrder === null || $sortOrder < 0 || $sortOrder > 999)) {
        $errors['sort_order'] = 'Thứ tự phải là số nguyên từ 0 đến 999.';
    }

    if ($errors !== []) {
        throw new ApiException(422, 'Vui lòng kiểm tra lại thông tin đã nhập.', $errors);
    }
    if ($duplicateErrors !== []) {
        throw new ApiException(409, 'Mã hoặc tên thể loại đã tồn tại.', $duplicateErrors);
    }

    return [
        'code' => $code,
        'name' => $name,
        'sort_order' => (int) $sortOrder,
    ];
}

class CategoryController
{
    private CategoryModel $model;

    public function __construct(CategoryModel $model)
    {
        $this->model = $model;
    }

    /**
     * No2: Tìm kiếm danh sách thể loại, phân trang mặc định 10 dòng/trang.
     */
    public function index(array $query): void
    {
        $keyword = search_keyword($query);
        $pagination = pagination_params(array_merge(['per_page' => 10], $query));
        if (!in_array($pagination['per_page'], [10, 20], true)) {
            throw new ApiException(422, 'Số dòng mỗi trang không hợp lệ.', [
                'per_page' => 'Chỉ hỗ trợ 10 hoặc 20 dòng mỗi trang.',
            ]);
        }
        $result = $this->model->search($keyword, $pagination);
        json_response(true, 'Tải danh sách thể loại thành công.', $result);
    }

    public function show(int $id): void
    {
        $item = $this->model->find($id);
        if ($item === null) throw new ApiException(404, 'Không tìm thấy thể loại.');
        json_response(true, 'Tải thể loại thành công.', $item);
    }

    /**
     * No3 / No4 (Bước 1 -> Bước 2): Kiểm tra dữ liệu phía PHP trước khi sang màn hình Xác nhận.
     */
    public function validateOnly(array $input, ?int $excludeId = null): void
    {
        if ($excludeId !== null && $this->model->find($excludeId) === null) {
            throw new ApiException(404, 'Không tìm thấy thể loại.');
        }
        $validated = validate_category_input($input, $this->model, $excludeId);
        json_response(true, 'Dữ liệu hợp lệ.', $validated);
    }

    /**
     * No4 (Bước 2 -> Bước 3): Kiểm tra lại toàn bộ điều kiện (gồm không trùng) rồi UPDATE.
     */
    public function update(int $id, array $input): void
    {
        if ($this->model->find($id) === null) {
            throw new ApiException(404, 'Không tìm thấy thể loại.');
        }

        $validated = validate_category_input($input, $this->model, $id);

        try {
            $updated = $this->model->update($id, $validated);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                validate_category_input($validated, $this->model, $id);
                throw new ApiException(409, 'Mã hoặc tên thể loại đã tồn tại.');
            }
            throw $exception;
        }

        if ($updated === null) {
            throw new ApiException(404, 'Không tìm thấy thể loại.');
        }

        json_response(true, 'Bạn đã cập nhật thành công thể loại.', $updated);
    }

    /**
     * No3 (Bước 2 -> Bước 3): Kiểm tra lại toàn bộ điều kiện (gồm không trùng) rồi INSERT.
     */
    public function store(array $input): void
    {
        $validated = validate_category_input($input, $this->model);

        try {
            $created = $this->model->create($validated);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                // Kiểm tra lại trường bị trùng trong trường hợp 2 request lưu đồng thời
                validate_category_input($validated, $this->model);
                throw new ApiException(409, 'Mã hoặc tên thể loại đã tồn tại.');
            }
            throw $exception;
        }

        json_response(true, 'Bạn đã đăng ký thành công thể loại.', $created, 201);
    }

    /**
     * No2: Xóa thể loại; chặn xóa nếu thể loại đang có sách.
     */
    public function destroy(int $id): void
    {
        $existing = $this->model->find($id);
        if ($existing === null) {
            throw new ApiException(404, 'Không tìm thấy thể loại.');
        }

        if ($this->model->countBooks($id) > 0) {
            throw new ApiException(409, 'Thể loại đang có sách, không thể xóa.');
        }

        try {
            $this->model->delete($id);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                throw new ApiException(409, 'Thể loại đang có sách, không thể xóa.');
            }
            throw $exception;
        }

        json_response(true, 'Đã xóa thể loại thành công.');
    }
}

// Endpoint: /app/controller/categories.php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'POST', 'PUT', 'DELETE']);

    // Quyền: chỉ thủ thư (admin) — kiểm tra $_SESSION['admin'] phía server.
    require_admin();
    if ($method !== 'GET') auth_require_csrf();

    $id = isset($_GET['id']) ? positive_integer($_GET['id'], 'id') : null;
    $action = isset($_GET['action']) && is_string($_GET['action']) ? trim($_GET['action']) : '';

    if ($method === 'DELETE' && $id === null) {
        throw new ApiException(422, 'Thiếu mã ID thể loại cần xóa.', ['id' => 'Vui lòng truyền tham số id.']);
    }
    if ($method === 'POST' && $id !== null && !in_array($action, ['validate', 'update'], true)) {
        throw new ApiException(400, 'Tạo mới thể loại không nhận tham số id trên URL.');
    }
    if ($method === 'POST' && $action === 'update' && $id === null) {
        throw new ApiException(422, 'Thiếu mã ID thể loại cần sửa.', ['id' => 'Vui lòng truyền tham số id.']);
    }
    if ($method === 'PUT' && $id === null) {
        throw new ApiException(422, 'Thiếu mã ID thể loại cần sửa.', ['id' => 'Vui lòng truyền tham số id.']);
    }

    $categoryModel = new CategoryModel(db());
    $controller = new CategoryController($categoryModel);

    switch ($method) {
        case 'GET':
            if ($action === 'options') {
                json_response(true, 'Tải danh sách thể loại thành công.', ['items' => $categoryModel->listOptions()]);
            }
            if ($id !== null) {
                $controller->show($id);
                break;
            }
            $controller->index($_GET);
            break;
        case 'POST':
            $body = read_json_body();
            if ($action === 'validate') {
                $controller->validateOnly($body, $id);
            } elseif ($action === 'update') {
                $controller->update($id, $body);
            } else {
                $controller->store($body);
            }
            break;
        case 'PUT':
            $controller->update($id, read_json_body());
            break;
        case 'DELETE':
            $controller->destroy($id);
            break;
    }
}
