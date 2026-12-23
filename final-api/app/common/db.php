<?php
declare(strict_types=1);
ini_set('zend.exception_ignore_args', '1');

function db(): PDO
{
    // Reuse one connection per request instead of opening one for every query.
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }

    // Cấu hình mặc định dùng chung cho cả nhóm.
    // Nếu máy cá nhân dùng cổng/mật khẩu khác, tạo file db.local.php (copy từ db.local.php.example).
    $config = [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'quan_ly_thu_vien',
        'username' => 'root',
        'password' => '',
    ];

    // Test/Apache có thể dùng config riêng qua biến môi trường; HTTP input không chọn được config.
    $localConfigPath = getenv('LIBRARY_DB_CONFIG') ?: __DIR__ . '/db.local.php';
    if (is_file($localConfigPath)) {
        $localConfig = require $localConfigPath;
        if (is_array($localConfig)) {
            $config = array_merge($config, $localConfig);
        }
    }
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $config['host'],
        $config['port'],
        $config['name']
    );

    $connection = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ]);
    return $connection;
}
