<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') exit(1);
$root=dirname(__DIR__,2);$command=$argv[1]??'';
if($command==='prepare') {
    $dir=$root.'/.runtime/acceptance'; if(!is_dir($dir)) mkdir($dir,0755,true);
    if(file_exists($dir.'/db.php')) throw new RuntimeException('Acceptance config already exists; preserve it.');
    $port = getenv('ACCEPTANCE_DB_PORT') ?: '3307';
    if (!in_array($port, ['3307','3317'], true)) throw new RuntimeException('Invalid test port.');
    $base = getenv('ACCEPTANCE_URL') ?: 'http://127.0.0.1:8080';
    if (!preg_match('~^http://(127\.0\.0\.1|localhost):\d+$~D', $base)) throw new RuntimeException('Loopback only.');
    $pdo=new PDO("mysql:host=127.0.0.1;port=$port;charset=utf8mb4",'root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $name='quan_ly_thu_vien_test_a_'.date('Ymd_His');
    $pdo->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    foreach(['schema','seed'] as $file) {
        $sql=str_replace('`quan_ly_thu_vien`','`'.$name.'`',file_get_contents($root.'/database/'.$file.'.sql'));
        if(str_contains($sql,'`quan_ly_thu_vien`')) throw new RuntimeException('SQL isolation failed.');$pdo->exec($sql);
    }
    $config=['host'=>'127.0.0.1','port'=>(int)$port,'name'=>$name,'username'=>'root','password'=>''];
    file_put_contents($dir.'/db.php','<?php return '.var_export($config,true).';');
    $mail = require $root.'/final-api/app/common/mail.local.php.example';
    $mail['activation_url'] = $base.'/activate';
    file_put_contents($dir.'/mail.php','<?php return '.var_export($mail,true).';');
    echo "Acceptance DB created; real local config unchanged.\n";exit;
}
require_once $root.'/final-api/app/common/db.php';$pdo=db();
if(!getenv('LIBRARY_DB_CONFIG')||!preg_match('/^quan_ly_thu_vien_test_a_\d{8}_\d{6}$/',$pdo->query('SELECT DATABASE()')->fetchColumn())) throw new RuntimeException('Acceptance config required.');
if($command==='check') {echo "Acceptance config verified.\n";exit;}
if($command==='probe') {
    // Tài khoản tạm xác minh Vite kết nối đúng DB fixture.
    $login='registration-'.bin2hex(random_bytes(8)).'@acceptance.test';
    $password=bin2hex(random_bytes(16));
    $pdo->prepare('INSERT INTO users(name,email,password,type,status) VALUES(?,?,?,1,1)')
        ->execute(['E2E probe',$login,password_hash($password,PASSWORD_DEFAULT)]);
    echo json_encode(compact('login','password'));
    exit;
}
if($command==='cleanup-e2e') {
    require_once $root.'/final-api/app/common/registration.php';
    $rows=$pdo->query("SELECT id,avatar FROM users WHERE email REGEXP '^(registration|created)-[a-z0-9]+@acceptance[.]test$' AND name LIKE '%E2E%'")->fetchAll();
    $delete=$pdo->prepare('DELETE FROM users WHERE id=?');
    foreach($rows as $row){$delete->execute([$row['id']]);delete_registration_avatar($row['avatar']);}
    $pdo->exec("DELETE FROM categories WHERE name LIKE 'Thể loại E2E %'");
    echo "Cleaned synthetic E2E fixtures only.\n";exit;
}
if($command==='seed-e2e') {
    $stmt=$pdo->prepare('INSERT INTO users (name,email,user_code,type,status,password,description) VALUES (?,?,?,?,?,?,?)');
    for($i=1;$i<=26;$i++) {
        $email='e2e'.$i.'@acceptance.test';
        $check=$pdo->prepare('SELECT id FROM users WHERE email=?');$check->execute([$email]);if($check->fetch()) continue;
        $stmt->execute(['Bạn đọc nghiệm thu '.$i,$email,'AE'.str_pad((string)$i,3,'0',STR_PAD_LEFT),$i%2+1,1,password_hash('E2ePass@123',PASSWORD_DEFAULT),'Fixture E2E độc lập']);
    }
    echo "Seeded fictional acceptance readers.\n";exit;
}
if($command==='get-user') {
    $email=$argv[2]??'';
    if(!str_ends_with($email,'@acceptance.test')) throw new RuntimeException('Only acceptance fixture.');
    $stmt=$pdo->prepare('SELECT id,status,reset_requested,auth_version,avatar FROM users WHERE email=?');$stmt->execute([$email]);echo json_encode($stmt->fetch());exit;
}
if($command==='scheduler-fixture') {
    $email='scheduler-'.bin2hex(random_bytes(4)).'@acceptance.test';
    $stmt=$pdo->prepare('INSERT INTO users (name,email,password,type,status,created) VALUES (?,?,?,1,0,NOW()-INTERVAL 2 DAY)');
    $stmt->execute(['Scheduler fixture',$email,password_hash('Fixture@123',PASSWORD_DEFAULT)]);
    echo json_encode(['id'=>(int)$pdo->lastInsertId(),'email'=>$email]);exit;
}
if($command==='expire') {
    $email=$argv[2]??'';if(!str_ends_with($email,'@acceptance.test')) throw new RuntimeException('Fixture only.');
    $stmt=$pdo->prepare('UPDATE users SET created=NOW()-INTERVAL 2 DAY WHERE email=? AND status=0');$stmt->execute([$email]);echo $stmt->rowCount();exit;
}
throw new RuntimeException('Unknown fixture command.');
