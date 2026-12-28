<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require_once dirname(__DIR__) . '/final-api/app/common/db.php';
require_once __DIR__.'/csrf.php';
$pdo = db();
if (!preg_match('/^quan_ly_thu_vien_test_a_\d{8}_\d{6}$/', $pdo->query('SELECT DATABASE()')->fetchColumn())
    || !in_array((int)$pdo->query('SELECT @@port')->fetchColumn(), [3307, 3317], true)) throw new RuntimeException('Chỉ chạy trên DB test cổng 3307 hoặc 3317.');
$base = $argv[1] ?? 'http://127.0.0.1:8000';
if (!preg_match('~^http://(127\.0\.0\.1|localhost):\d+$~', $base)) throw new RuntimeException('Chỉ localhost.');
$jar = tempnam(sys_get_temp_dir(), 't2a');
$results = [];
$lastHeaders = '';
function req(string $path, string $method='GET', ?array $body=null, ?string $cookie=null): array {
    global $base,$jar,$lastHeaders;
    $lastHeaders = '';
    $ch=curl_init($base.'/app/controller/'.$path);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_TIMEOUT=>10,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Origin: http://localhost:5173']]);
    curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($ch, $line) use (&$lastHeaders) { $lastHeaders .= $line; return strlen($line); });
    if ($cookie===null) curl_setopt_array($ch,[CURLOPT_COOKIEFILE=>$jar,CURLOPT_COOKIEJAR=>$jar]);
    if(in_array($method,['POST','DELETE'],true)) {
        $headers=test_csrf_headers($ch,$base,['Content-Type: application/json','Origin: http://localhost:5173']);
        $lastHeaders='';
        curl_setopt_array($ch,[CURLOPT_URL=>$base.'/app/controller/'.$path,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>$headers]);
    }
    if ($body!==null) curl_setopt($ch,CURLOPT_POSTFIELDS,json_encode($body));
    if ($cookie!==null) curl_setopt($ch,CURLOPT_COOKIE,$cookie);
    $raw=curl_exec($ch);
    if ($raw===false) throw new RuntimeException(curl_error($ch));
    $status=curl_getinfo($ch,CURLINFO_HTTP_CODE); unset($ch);
    return [$status,json_decode($raw,true,512,JSON_THROW_ON_ERROR)];
}
function check(string $id,bool $pass): void { global $results; $results[$id]=$pass?'PASS':'FAIL'; echo "$id: {$results[$id]}\n"; }
function loginAs($login,$password): array { return req('auth.php?action=login','POST',compact('login','password')); }
function sid(): string { global $jar; foreach(file($jar) as $l) if(str_contains($l,'PHPSESSID')) return 'PHPSESSID='.trim(explode("\t",$l)[6]); return ''; }
$originalUsers=$pdo->query('SELECT id,last_login,updated FROM users')->fetchAll();
$originalAdmins=$pdo->query('SELECT id,updated FROM admins')->fetchAll();
try {
    req('auth.php?action=logout','POST',[]);
    check('B01',req('auth.php?action=me')[0]===401);
    check('C01',req('categories.php')[0]===401);
    foreach ([['A01','','User1234','login','Hãy nhập login id'],['A02','abc','User1234','login','Hãy nhập login id tối thiểu 4 ký tự'],['A03','admin001','','password','Hãy nhập password'],['A04','admin001','12345','password','Hãy nhập mật khẩu tối thiểu 6 ký tự']] as [$id,$login,$password,$field,$msg]) {
        [$s,$d]=loginAs($login,$password); check($id,$s===422 && ($d['errors'][$field]??'')===$msg);
    }
    foreach (['' => 'Hãy nhập login id', 'abc' => 'Hãy nhập login id tối thiểu 4 ký tự'] as $email => $message) {
        [$status, $data] = req('auth.php?action=login', 'POST', ['account_type'=>'user', 'email'=>$email, 'password'=>'User1234']);
        check('A-user-min-'.strlen($email), $status === 422 && ($data['errors']['email'] ?? null) === $message);
    }
    check('A05',loginAs('none@library.edu.vn','User1234')[0]===401);
    check('A06',loginAs('admin001','Wrong123')[0]===401);
    check('T01-types',loginAs([],42)[0]===422);
    check('T02-password-spaces',loginAs('admin001',' Admin123 ')[0]===401);
    check('A07',loginAs('admin001','Admin123')[1]['data']['role']==='admin');
    check('T06-cookie',stripos($lastHeaders,'HttpOnly')!==false && stripos($lastHeaders,'SameSite=Lax')!==false);
    check('T07-role-ignored',req('auth.php?action=login','POST',['login'=>'admin001','password'=>'Admin123','role'=>'user'])[1]['data']['role']==='admin');
    $old=sid();
    check('B02',req('auth.php?action=me')[1]['data']['login_id']==='admin001');
    check('C03',req('categories.php')[0]===200);
    [$s,$d]=req('categories.php','POST',['code'=>'T2ATEST','name'=>'Thể loại kiểm thử A','sort_order'=>99]);
    check('E04',$s===201);
    if($s===201) req('categories.php?id='.$d['data']['id'],'DELETE');
    check('B05',req('auth.php?action=logout','POST',[])[0]===200);
    check('B06',req('auth.php?action=me')[0]===401);
    check('B07',req('auth.php?action=me','GET',null,$old)[0]===401);
    $pdo->exec('UPDATE users SET last_login=NULL WHERE id=1');
    check('A08',loginAs('gv.lan@library.edu.vn','User1234')[1]['data']['role']==='user');
    check('A14',$pdo->query('SELECT last_login FROM users WHERE id=1')->fetchColumn()!==null);
    check('B03',req('auth.php?action=me')[1]['data']['name']==='Nguyễn Thị Lan');
    check('C02',req('categories.php')[0]===403);
    $pdo->exec('UPDATE users SET status=2 WHERE id=1'); check('B08',req('auth.php?action=me')[0]===401);
    $pdo->exec('UPDATE users SET status=1 WHERE id=1');
    check('A09',loginAs('sv.minh@library.edu.vn','User1234')[1]['data']['type']===2);
    check('A10',loginAs('sv.chua_kich_hoat@library.edu.vn','User1234')[0]===403);
    check('A11',loginAs('sv.bikhoa@library.edu.vn','User1234')[0]===403);
    $pdo->exec('UPDATE users SET status=3 WHERE id=6');
    check('T08-invalid-status',loginAs('sv.bikhoa@library.edu.vn','User1234')[0]===403);
    $pdo->exec('UPDATE users SET status=2 WHERE id=6');
    loginAs('admin002','Admin123'); $pdo->exec('UPDATE admins SET actived_flag=0 WHERE id=2');
    check('B09',req('auth.php?action=me')[0]===401); check('A12',loginAs('admin002','Admin123')[0]===401);
    $pdo->exec('UPDATE admins SET actived_flag=1 WHERE id=2');
    $stmt=$pdo->prepare('INSERT INTO users (email,name,type,status,password) VALUES (?,?,?,?,?)');
    $stmt->execute(['admin001','T2 Test',1,1,password_hash('Other123',PASSWORD_DEFAULT)]);
    check('A13',loginAs('admin001','Admin123')[0]===401); $pdo->exec("DELETE FROM users WHERE email='admin001'");
    $collision = bin2hex(random_bytes(5)).'@a.test';
    $secret = bin2hex(random_bytes(10));
    $pdo->prepare('INSERT INTO admins(login_id,password) VALUES(?,?)')->execute([$collision,password_hash($secret,PASSWORD_DEFAULT)]);
    $adminId = $pdo->lastInsertId();
    try {
        $stmt->execute([$collision,'Overlap',1,1,password_hash(bin2hex(random_bytes(10)),PASSWORD_DEFAULT)]);
        $userId = $pdo->lastInsertId();
        check('A13-explicit',req('auth.php?action=login','POST',[
            'account_type'=>'admin','login_id'=>$collision,'password'=>$secret
        ])[0]===401);
    } finally {
        if (isset($userId)) $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$userId]);
        $pdo->prepare('DELETE FROM admins WHERE id=?')->execute([$adminId]);
    }
    loginAs('admin001','Admin123'); $old=sid(); loginAs('gv.lan@library.edu.vn','User1234');
    check('B10',req('auth.php?action=me')[1]['data']['role']==='user' && req('categories.php')[0]===403 && req('auth.php?action=me','GET',null,$old)[0]===401);
    check('T03-method',req('auth.php?action=login')[0]===405);
    check('T04-action',req('auth.php?action=unknown')[0]===400);
    check('T05-no-secrets',!array_intersect(['password','activation_token','reset_requested'],array_keys(req('auth.php?action=me')[1]['data'])));
    [$status, $payload] = req('profile.php');
    check('E02', $status===200 && $payload['success']===true && $payload['code']===$status
        && $payload['data']['email']===$pdo->query('SELECT email FROM users WHERE id=1')->fetchColumn()
        && stripos($lastHeaders,'Content-Type: application/json')!==false);
} finally {
    req('auth.php?action=logout','POST',[]);
    $pdo->exec('UPDATE users SET status=1 WHERE id=1'); $pdo->exec('UPDATE admins SET actived_flag=1 WHERE id=2');
    $pdo->exec('UPDATE users SET status=2 WHERE id=6');
    $stmt=$pdo->prepare('UPDATE users SET last_login=?, updated=? WHERE id=?');
    foreach($originalUsers as $row) $stmt->execute([$row['last_login'],$row['updated'],$row['id']]);
    $stmt=$pdo->prepare('UPDATE admins SET updated=? WHERE id=?');
    foreach($originalAdmins as $row) $stmt->execute([$row['updated'],$row['id']]);
    $pdo->exec("DELETE FROM users WHERE email='admin001'"); $pdo->exec("DELETE FROM categories WHERE code='T2ATEST'");
    unlink($jar);
}
file_put_contents(dirname(__DIR__).'/.runtime/api-results.json',json_encode($results,JSON_PRETTY_PRINT));
exit(in_array('FAIL',$results,true)?1:0);
