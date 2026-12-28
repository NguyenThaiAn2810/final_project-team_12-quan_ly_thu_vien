<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require_once dirname(__DIR__) . '/final-api/app/common/db.php';
require_once __DIR__.'/csrf.php';
$pdo = db();
if (!preg_match('/^quan_ly_thu_vien_test_a_\d{8}_\d{6}$/', $pdo->query('SELECT DATABASE()')->fetchColumn())
    || !in_array((int)$pdo->query('SELECT @@port')->fetchColumn(), [3307, 3317], true)) throw new RuntimeException('Chỉ chạy trên DB test cô lập cổng 3307 hoặc 3317.');
$base = $argv[1] ?? 'http://localhost:5173';
if (!preg_match('~^http://(127\.0\.0\.1|localhost):\d+$~', $base)) throw new RuntimeException('Chỉ localhost.');
$configPath = getenv('LIBRARY_MAIL_CONFIG') ?: dirname(__DIR__) . '/final-api/app/common/mail.local.php';
$mailConfig = require $configPath;
if (($mailConfig['host'] ?? '') !== '127.0.0.1' || ($mailConfig['port'] ?? 0) !== 1025) throw new RuntimeException('Test chỉ dùng Mailpit local.');
$originalConfig = file_get_contents($configPath);
$prefix = 'regtest-' . bin2hex(random_bytes(5));
$fixtureDir = sys_get_temp_dir() . '/' . $prefix;
mkdir($fixtureDir);
$gif = $fixtureDir . '/avatar.gif';
file_put_contents($gif, base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'));
$fake = $fixtureDir . '/fake.png'; file_put_contents($fake, '<?php echo "invalid image";');
$large = $fixtureDir . '/large.gif'; file_put_contents($large, str_repeat('a', 2 * 1024 * 1024 + 1));
$jar = $fixtureDir . '/cookies.txt';
$results = [];
$createdIds = [];
$avatarNames = [];
function check(string $label, bool $pass): void {
    global $results;
    $results[$label] = $pass ? 'PASS' : 'FAIL';
    echo $label . ': ' . $results[$label] . PHP_EOL;
}
function request(string $action, ?array $body = null, bool $multipart = false, bool $session = false, string $method = 'POST'): array {
    global $base, $jar;
    $ch = curl_init($base . '/app/controller/auth.php?action=' . $action);
    $headers = ['Origin: http://localhost:5173'];
    if (!$multipart) $headers[] = 'Content-Type: application/json';
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers, CURLOPT_TIMEOUT => 20]);
    if ($session) curl_setopt_array($ch, [CURLOPT_COOKIEFILE => $jar, CURLOPT_COOKIEJAR => $jar]);
    else curl_setopt($ch,CURLOPT_COOKIEFILE,'');
    if($method==='POST') {
        $headers=test_csrf_headers($ch,$base,$headers);
        curl_setopt_array($ch,[CURLOPT_URL=>$base.'/app/controller/auth.php?action='.$action,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>$headers]);
    }
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $multipart ? $body : json_encode($body));
    $raw = curl_exec($ch);
    if ($raw === false) throw new RuntimeException('API transport failed: ' . curl_errno($ch));
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE); unset($ch);
    return [$status, json_decode($raw, true, 512, JSON_THROW_ON_ERROR)];
}
function values(string $suffix): array {
    global $prefix;
    return ['name' => 'Bạn đọc kiểm thử', 'email' => $prefix . '-' . $suffix . '@example.test',
        'password' => 'Library@123', 'password_confirmation' => 'Library@123'];
}
function row(string $email): ?array {
    global $pdo, $createdIds, $avatarNames;
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?'); $stmt->execute([$email]);
    $row = $stmt->fetch();
    if (!$row) return null;
    $createdIds[] = $row['id'];
    if ($row['avatar']) $avatarNames[] = $row['avatar'];
    return $row;
}
function mailbox(string $path): array {
    $raw = file_get_contents('http://127.0.0.1:8025/api/v1/' . $path);
    if ($raw === false) throw new RuntimeException('Mailpit unavailable.');
    return json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
}
try {
    foreach ([['empty-name','name',''], ['empty-email','email',''], ['email-format','email','not-an-email'],
        ['name-long','name',str_repeat('a',101)], ['email-long','email',str_repeat('a',95).'@example.test'],
        ['password-empty','password',''], ['too-short','password','Aa1!abc'], ['too-long','password',str_repeat('Aa1!',9)],
        ['no-letter','password','12345678'], ['no-digit','password','Library@abc'],
        ['control-char','password',"Lib\0rary@123"], ['no-confirm','password_confirmation',''],
        ['wrong-confirm','password_confirmation','Different@123'], ['type-array','password',[]], ['type-name','name',42],
        ['type-email','email',[]], ['type-confirm','password_confirmation',[]]] as [$id, $field, $value]) {
        $input = values('invalid'); $input[$field] = $value;
        if ($field === 'password') $input['password_confirmation'] = $value;
        [$status, $data] = request('register_validate', $input);
        [$finalStatus, $finalData] = request('register', $input);
        check('R-' . $id, $status === 422 && isset($data['errors'][$field]) && $finalStatus === 422 && isset($finalData['errors'][$field]));
    }
    foreach (['lowercase1','UPPERCASE2','a1234567',str_repeat('a1',16)] as $index => $password) {
        $valid = values('policy');
        $valid['password'] = $valid['password_confirmation'] = $password;
        check('R-policy-'.$index, request('register_validate', $valid)[0] === 200);
    }
    $input = values('main');
    check('R-validate-no-write', request('register_validate', $input)[0] === 200 && row($input['email']) === null);
    $input['role'] = 'admin'; $input['status'] = 1; $input['type'] = 2; $input['user_code'] = 'ADMIN';
    [$status, $data] = request('register', $input, false, true);
    check('R-created', $status === 201);
    $registered = row($input['email']);
    if (!$registered) throw new RuntimeException('Registration failed; cannot continue flow.');
    check('R-server-owned-fields', (int)$registered['status'] === 0 && (int)$registered['type'] === 1 && $registered['user_code'] === null);
    check('R-hashed-password', $registered['password'] !== $input['password'] && password_verify($input['password'], $registered['password']));
    check('R-token-expiry', preg_match('/^[a-f0-9]{64}$/D', $registered['activation_token']) === 1
        && abs(strtotime($registered['token_expired']) - strtotime($registered['created']) - 86400) < 5);
    check('R-no-secret-response', array_keys($data['data']) === ['email'] && !str_contains(json_encode($data), $registered['activation_token']));
    check('R-no-auto-login', request('me', null, false, true, 'GET')[0] === 401);
    check('R-unactivated-login', request('login', ['login'=>$input['email'],'password'=>$input['password']])[0] === 403);
    [$status, $data] = request('register', $input);
    check('R-duplicate-email', $status === 422 && $data['errors']['email'] === 'Email đã được đăng ký.');
    $messages = mailbox('messages'); $delivered = null;
    foreach ($messages['messages'] ?? [] as $item) {
        if (($item['To'][0]['Address'] ?? '') === $input['email']) $delivered = mailbox('message/' . $item['ID']);
    }
    check('R-smtp-delivery', $delivered !== null && ($delivered['Subject'] ?? '') === '[Quản lý thư viện] Kích hoạt tài khoản'
        && str_contains($delivered['Text'] ?? '', $mailConfig['activation_url'].'?token='.$registered['activation_token'])
        && str_contains($delivered['Text'], 'hiệu lực 24 giờ; quá hạn tài khoản sẽ bị xóa')
        && !str_contains($delivered['Text'] ?? '', $input['password']));
    check('R-activate-method', request('activate', null, false, false, 'GET')[0] === 405);
    [$status, $data] = request('activate', ['token'=>null]);
    check('R-missing-token', $status === 400 && $data['message'] === 'Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.');
    check('R-invalid-token', request('activate', ['token'=>'bad'])[0] === 400);
    check('R-unknown-token', request('activate', ['token'=>str_repeat('f',64)])[0] === 400);
    check('R-activation', request('activate', ['token'=>$registered['activation_token']])[0] === 200);
    $active = row($input['email']);
    check('R-token-cleared', (int)$active['status'] === 1 && $active['activation_token'] === null && $active['token_expired'] === null);
    check('R-one-use-token', request('activate', ['token'=>$registered['activation_token']])[0] === 400);
    [$status,$data] = request('login', ['login'=>$input['email'],'password'=>$input['password']], false, true);
    check('R-login-after-activation', $status === 200 && $data['data']['role'] === 'user');
    check('R-me-after-registration', request('me', null, false, true, 'GET')[0] === 200);
    request('logout', [], false, true);

    $input = values('avatar'); $input['avatar'] = new CURLFile($gif,'image/gif','avatar.gif');
    check('R-avatar-validation', request('register_validate', $input, true)[0] === 200);
    $wideGif = $fixtureDir.'/wide.gif';
    file_put_contents($wideGif, substr_replace(file_get_contents($gif), pack('v', 6001), 6, 2));
    $wide = array_replace($input, ['avatar'=>new CURLFile($wideGif,'image/gif','wide.gif')]);
    [$status, $data] = request('register_validate', $wide, true);
    check('R-avatar-dimensions', $status === 422 && $data['errors']['avatar'] === 'Chiều rộng và chiều cao avatar không vượt quá 6000 px.');
    check('R-avatar-save', request('register', $input, true)[0] === 201);
    $withAvatar = row($input['email']);
    check('R-avatar-random-name', $withAvatar && preg_match('/^[a-f0-9]{32}\.gif$/D', $withAvatar['avatar']) === 1
        && is_file(dirname(__DIR__) . '/final-api/web/avatar/' . $withAvatar['avatar']));
    $input['avatar'] = new CURLFile($fake,'image/png','fake.png'); $input['email'] = values('bad-image')['email'];
    check('R-avatar-mime', request('register', $input, true)[0] === 422);
    $input['avatar'] = new CURLFile($gif,'image/gif','avatar.php');
    check('R-avatar-extension', request('register', $input, true)[0] === 422);
    $input['avatar'] = new CURLFile($large,'image/gif','large.gif');
    check('R-avatar-size', request('register', $input, true)[0] === 422);

    $stmt = $pdo->prepare('UPDATE users SET token_expired=NOW()-INTERVAL 1 HOUR WHERE id=?'); $stmt->execute([$withAvatar['id']]);
    check('R-expired-token', request('activate', ['token'=>$withAvatar['activation_token']])[0] === 410);
    $stmt = $pdo->prepare('UPDATE users SET created=NOW()-INTERVAL 2 DAY WHERE id=?'); $stmt->execute([$withAvatar['id']]);
    $input = values('avatar');
    check('R-replace-expired-registration', request('register', $input)[0] === 201 && row($input['email'])['id'] !== $withAvatar['id']);
    clearstatcache();
    check('R-remove-expired-avatar', !is_file(dirname(__DIR__).'/final-api/web/avatar/'.$withAvatar['avatar']));
    check('R-old-token-invalid-after-replace', request('activate', ['token'=>$withAvatar['activation_token']])[0] === 400);

    // Kiểm thử rollback SMTP bằng cấu hình local tạm thời, luôn phục hồi ở finally.
    $mailConfig['port'] = 1;
    file_put_contents($configPath, '<?php return ' . var_export($mailConfig, true) . ';');
    $input = values('mailfail'); $input['avatar'] = new CURLFile($gif,'image/gif','avatar.gif');
    $before = glob(dirname(__DIR__).'/final-api/web/avatar/*') ?: [];
    [$status, $data] = request('register', $input, true);
    check('R-smtp-failure', $status === 503 && $data['message'] === 'Không gửi được email kích hoạt, vui lòng thử lại sau.');
    check('R-smtp-failure-rollback', row($input['email']) === null && $before === (glob(dirname(__DIR__).'/final-api/web/avatar/*') ?: []));
    file_put_contents($configPath, $originalConfig);

    $input = values('spaces'); $input['password'] = $input['password_confirmation'] = ' Library@123 ';
    check('R-password-not-trimmed', request('register', $input)[0] === 201 && password_verify($input['password'], row($input['email'])['password']));
    $input = values('unicode');
    $input['password'] = $input['password_confirmation'] = str_repeat('ệ', 31).'1';
    check('R-unicode-full', request('register', $input)[0] === 201
        && password_verify($input['password'], row($input['email'])['password'])
        && !password_verify(str_repeat('ệ',31).'2', row($input['email'])['password']));
    // Fresh session; 5 lần tạo tài khoản, lần 6 bị giới hạn.
    for ($i=0; $i<6; $i++) {
        $input = values('limit-'.$i);
        $code = request('register', $input, false, true)[0];
        row($input['email']);
        check('R-rate-limit-'.$i, $code === ($i < 5 ? 201 : 429));
    }
} finally {
    file_put_contents($configPath, $originalConfig);
    // Xóa đúng email của lượt test này; không bao giờ DELETE khi danh sách ID rỗng.
    $ids = [];
    try {
        foreach (mailbox('messages')['messages'] ?? [] as $item) {
            $recipient = $item['To'][0]['Address'] ?? '';
            if (str_starts_with($recipient, $prefix . '-') && str_ends_with($recipient, '@example.test')) $ids[] = $item['ID'];
        }
    } catch (Throwable $error) { echo "Không dọn được email local; tiếp tục dọn DB/ảnh.\n"; }
    if ($ids) {
        $ch = curl_init('http://127.0.0.1:8025/api/v1/messages');
        curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => 'DELETE', CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POSTFIELDS => json_encode(['IDs' => $ids]), CURLOPT_TIMEOUT => 10]);
        curl_exec($ch); unset($ch);
    }
    $stmt = $pdo->prepare('DELETE FROM users WHERE email LIKE ?'); $stmt->execute([$prefix.'-%@example.test']);
    clearstatcache();
    foreach (array_unique($avatarNames) as $avatarName) {
        $path = dirname(__DIR__).'/final-api/web/avatar/'.$avatarName;
        if (is_file($path)) unlink($path);
    }
    foreach (glob($fixtureDir.'/*') as $path) unlink($path);
    rmdir($fixtureDir);
}
file_put_contents(dirname(__DIR__).'/.runtime/registration-results.json', json_encode($results, JSON_PRETTY_PRINT));
exit(in_array('FAIL', $results, true) ? 1 : 0);
