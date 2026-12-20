<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$root = dirname(__DIR__);
$path = $root . '/final-api/app/common/db.local.php';
if (file_exists($path)) throw new RuntimeException('db.local.php đã tồn tại; không ghi đè.');
$name = 'quan_ly_thu_vien_test_a_' . date('Ymd_His');
$pdo = new PDO('mysql:host=127.0.0.1;port=3307;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
// CREATE không có IF NOT EXISTS: dừng nếu tên đã tồn tại.
$pdo->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
foreach (['schema', 'seed'] as $file) {
    $sql = str_replace('`quan_ly_thu_vien`', '`' . $name . '`', file_get_contents($root . '/database/' . $file . '.sql'));
    if (str_contains($sql, '`quan_ly_thu_vien`')) throw new RuntimeException('SQL chưa cô lập.');
    $pdo->exec($sql);
}
$config = ['host'=>'127.0.0.1','port'=>3307,'name'=>$name,'username'=>'root','password'=>''];
file_put_contents($path, "<?php\nreturn " . var_export($config, true) . ";\n");
echo "Created isolated DB: $name\n";
