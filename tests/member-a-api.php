<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') exit(1);
require_once dirname(__DIR__).'/final-api/app/common/db.php';
require_once __DIR__.'/csrf.php';
$pdo=db();
if(!preg_match('/^quan_ly_thu_vien_test_a_\d{8}_\d{6}$/',$pdo->query('SELECT DATABASE()')->fetchColumn()) || !in_array((int)$pdo->query('SELECT @@port')->fetchColumn(), [3307, 3317], true)) throw new RuntimeException('Chỉ chạy DB test A cổng 3307 hoặc 3317.');
$configPath=getenv('LIBRARY_MAIL_CONFIG') ?: dirname(__DIR__).'/final-api/app/common/mail.local.php'; $config=require $configPath; $originalConfig=file_get_contents($configPath);
if(($config['host']??'')!=='127.0.0.1'||($config['port']??0)!==1025) throw new RuntimeException('Chỉ SMTP test local.');
$base=$argv[1]??'http://localhost:5173';
if(!preg_match('~^http://(localhost|127\.0\.0\.1):\d+$~',$base)) throw new RuntimeException('Chỉ localhost.');
$prefix='membera-'.bin2hex(random_bytes(4));
$dir=sys_get_temp_dir().'/'.$prefix; mkdir($dir);
$gif=$dir.'/avatar.gif'; file_put_contents($gif,base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'));
$results=[]; $avatars=[]; $ids=[];
function check(string $id,string $input,string $expected,bool $pass):void {
    global $results; $results[]=['id'=>$id,'input'=>$input,'expected'=>$expected,'actual'=>$pass?'Đạt':'Không đạt','status'=>$pass?'PASS':'FAIL']; echo "$id: ".($pass?'PASS':'FAIL')."\n";
}
function callApi(string $path,string $method='GET',?array $body=null,string $client='admin',bool $csrf=true,string $origin='http://localhost:5173'):array {
    global $base,$dir;
    $ch=curl_init($base.'/app/controller/'.$path);
    $multipart=$body && count(array_filter($body,fn($value)=>$value instanceof CURLFile))>0;
    $headers=['Origin: '.$origin]; if(!$multipart) $headers[]='Content-Type: application/json';
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>$dir.'/'.$client.'.cookies',CURLOPT_COOKIEJAR=>$dir.'/'.$client.'.cookies',CURLOPT_TIMEOUT=>20,CURLOPT_HTTPHEADER=>$headers]);
    if($csrf && in_array($method,['POST','DELETE'],true)) $headers=test_csrf_headers($ch,$base,$headers);
    curl_setopt_array($ch,[CURLOPT_URL=>$base.'/app/controller/'.$path,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>$headers]);
    if($body!==null) curl_setopt($ch,CURLOPT_POSTFIELDS,$multipart?$body:json_encode($body));
    $raw=curl_exec($ch); if($raw===false) throw new RuntimeException('HTTP test failed: '.curl_errno($ch));
    $status=curl_getinfo($ch,CURLINFO_HTTP_CODE); unset($ch);
    return [$status,json_decode($raw,true,512,JSON_THROW_ON_ERROR)];
}
function fixture(string $suffix,int $status=1):array {
    global $prefix,$pdo,$ids;
    $email=$prefix.'-'.$suffix.'@example.test';
    $stmt=$pdo->prepare('INSERT INTO users (name,email,password,type,status) VALUES (?,?,?,2,?)');
    $stmt->execute(['Bạn đọc kiểm thử',$email,password_hash('Start@123',PASSWORD_DEFAULT),$status]);
    $id=(int)$pdo->lastInsertId(); $ids[]=$id; return ['id'=>$id,'email'=>$email];
}
function userRow(int $id):array {global $pdo; $stmt=$pdo->prepare('SELECT * FROM users WHERE id=?');$stmt->execute([$id]);return $stmt->fetch()?:[];}
try {
    check('ENV01','PHP/Vite/DB thật','GET me 401',callApi('auth.php?action=me','GET',null,'guest')[0]===401);
    check('SEC01','POST login thiếu CSRF','403',callApi('auth.php?action=login','POST',['login'=>'admin001','password'=>'Admin123'],'guest',false)[0]===403);
    callApi('auth.php?action=csrf','GET',null,'admin');
    $before=file_get_contents($dir.'/admin.cookies');
    check('AUTH01','Admin seed','200',callApi('auth.php?action=login','POST',['login'=>'admin001','password'=>'Admin123'])[0]===200);
    check('SEC02','Session fixation','Cookie ID được quay sau login',$before!==file_get_contents($dir.'/admin.cookies'));
    check('READ01','Guest GET readers','401',callApi('readers.php','GET',null,'guest')[0]===401);
    check('READ02','Admin GET readers','200 + 10 dòng/trang',callApi('readers.php')[1]['data']['pagination']['per_page']===10);
    check('READ03','Filter status=0','Chỉ pending',!array_filter(callApi('readers.php?status=0')[1]['data']['items'],fn($row)=>(int)$row['status']!==0));
    check('READ04','type=2, page size20','Chỉ sinh viên',!array_filter(callApi('readers.php?type=2&per_page=20')[1]['data']['items'],fn($row)=>(int)$row['type']!==2));
    check('READ05','status[]=1','422',callApi('readers.php?status[]=1')[0]===422);
    check('SEC03','SQL injection từ khóa','200 không lộ lỗi SQL',callApi('readers.php?q='.rawurlencode("' OR 1=1 --"))[0]===200);
    check('SEC04','SQL injection login','401',callApi('auth.php?action=login','POST',['login'=>"' OR 1=1 --",'password'=>'Wrong@123'],'guest')[0]===401);
    $fixture=fixture('main'); $pending=fixture('pending',0); $other=fixture('other');
    callApi('auth.php?action=login','POST',['login'=>$fixture['email'],'password'=>'Start@123'],'user');
    check('READ06','User GET readers','403',callApi('readers.php','GET',null,'user')[0]===403);
    check('SEC05','User POST khóa tài khoản','403',callApi('readers.php?action=lock','POST',['id'=>$other['id']],'user')[0]===403);
    check('SEC06','Admin POST lock thiếu CSRF','403 + không đổi status',callApi('readers.php?action=lock','POST',['id'=>$fixture['id']],'admin',false)[0]===403 && (int)userRow($fixture['id'])['status']===1);
    check('SEC07','Origin ngoài allowlist','403',callApi('readers.php','GET',null,'admin',false,'https://untrusted.example')[0]===403);
    check('READ07','Khóa pending','409',callApi('readers.php?action=lock','POST',['id'=>$pending['id']])[0]===409);
    check('READ08','Khóa active','200',callApi('readers.php?action=lock','POST',['id'=>$fixture['id']])[0]===200);
    check('READ09','Phiên bị khóa','me 401',callApi('auth.php?action=me','GET',null,'user')[0]===401);
    check('READ10','Khóa lặp','409',callApi('readers.php?action=lock','POST',['id'=>$fixture['id']])[0]===409);
    $lockedForgot = callApi('auth.php?action=forgot_password','POST',['email'=>$fixture['email']],'forgot-locked');
    check('FORGOT-locked','Tài khoản bị khóa','Không bật cờ, không tiết lộ trạng thái',
        $lockedForgot[0]===200 && (int)userRow($fixture['id'])['reset_requested']===0);
    check('READ11','Mở khóa','200',callApi('readers.php?action=unlock','POST',['id'=>$fixture['id']])[0]===200);

    $create=['name'=>'Bạn đọc mới','email'=>$prefix.'-create@example.test','type'=>'1','user_code'=>'MA'.bin2hex(random_bytes(3)), 'description'=>'Bạn đọc do thủ thư thêm.','password'=>'Created@123'];
    check('CREATE01','Thiếu avatar bắt buộc','422',callApi('readers.php?action=validate','POST',$create)[0]===422);
    [$status, $emptyForm] = callApi('readers.php?action=validate','POST',['name'=>'']);
    check('CREATE-required','Thiếu thông tin và avatar','422 đủ bảy lỗi',
        $status===422 && $emptyForm['errors']==[
            'name'=>'Hãy nhập họ và tên.', 'email'=>'Hãy nhập email.', 'type'=>'Hãy chọn phân loại.',
            'user_code'=>'Hãy nhập ID.', 'description'=>'Hãy nhập mô tả chi tiết.',
            'password'=>'Hãy nhập mật khẩu ban đầu.', 'avatar'=>'Hãy chọn avatar.',
        ]);
    $create['avatar']=new CURLFile($gif,'image/gif','avatar.gif');
    check('CREATE02','No9 validation','200 không insert',callApi('readers.php?action=validate','POST',$create)[0]===200);
    $bad=$create; $bad['user_code']='not valid!'; check('CREATE03','Mã sai định dạng','422',callApi('readers.php?action=create','POST',$bad)[0]===422);
    $bad=$create; $bad['type']='admin'; check('CREATE04','Phân loại giả','422',callApi('readers.php?action=create','POST',$bad)[0]===422);
    $bad=$create; $bad['description']=''; check('CREATE05','Mô tả trống','422',callApi('readers.php?action=create','POST',$bad)[0]===422);
    $bad=$create; unset($bad['password']);
    $missingPassword = callApi('readers.php?action=validate','POST',$bad);
    check('CREATE10','Mật khẩu ban đầu trống','Hãy nhập mật khẩu ban đầu.',$missingPassword[0]===422
        && ($missingPassword[1]['errors']['password']??'')==='Hãy nhập mật khẩu ban đầu.');
    $lowercaseCreate = $create;
    $lowercaseCreate['password'] = 'lowercase1';
    check('CREATE11','No9 chữ thường + số','200',callApi('readers.php?action=validate','POST',$lowercaseCreate)[0]===200);
    $long = $create;
    $long['password'] = str_repeat('ệ', 31).'1';
    check('CREATE-unicode','32 ký tự Unicode','200',callApi('readers.php?action=validate','POST',$long)[0]===200);
    $tooLong = array_replace($create, ['name'=>str_repeat('a',101), 'user_code'=>str_repeat('A',11),
        'email'=>str_repeat('a',95).'@example.test', 'password'=>str_repeat('ệ',32).'1', 'description'=>str_repeat('x',1001)]);
    [$status, $data] = callApi('readers.php?action=validate','POST',$tooLong);
    check('CREATE-lengths','Vượt giới hạn của 5 trường','422 và lỗi từng trường', $status===422 && $data['errors']==[
        'name'=>'Không nhập quá 100 ký tự.', 'email'=>'Không nhập quá 100 ký tự.',
        'password'=>'Mật khẩu từ 8 đến 32 ký tự.', 'user_code'=>'Chỉ nhập không quá 10 ký tự chữ hoặc số tiếng Anh.',
        'description'=>'Không nhập quá 1000 ký tự.',
    ]);
    check('CREATE06','Admin thêm bạn đọc thật','201',callApi('readers.php?action=create','POST',$create)[0]===201);
    $stmt=$pdo->prepare('SELECT id FROM users WHERE email=?');$stmt->execute([$create['email']]);$createdId=(int)$stmt->fetchColumn();$ids[]=$createdId;$created=userRow($createdId);$avatars[]=$created['avatar'];
    check('CREATE07','Tài khoản admin thêm','Active/type/code đúng', (int)$created['status']===1 && (int)$created['type']===1 && $created['user_code']===$create['user_code'] && $created['activation_token']===null);
    check('CREATE08','Trùng mã/email','422',callApi('readers.php?action=create','POST',$create)[0]===422);
    foreach (['name','email','user_code','description'] as $field) {
        $matches = callApi('readers.php?q='.rawurlencode($create[$field]))[1]['data']['items'];
        check('SEARCH-'.$field,'Tìm theo '.$field,'Có bạn đọc vừa tạo',in_array($createdId,array_column($matches,'id'),true));
    }
    foreach (['%', '_'] as $symbol) {
        $items = callApi('readers.php?q='.rawurlencode($prefix.$symbol.'create'))[1]['data']['items'];
        check('SEARCH-literal-'.$symbol,'Ký tự đặc biệt trong từ khóa','Không khớp dấu gạch ngang', $items===[]);
    }
    $order = array_column(callApi('readers.php')[1]['data']['items'],'id');
    $sorted = $order;
    rsort($sorted);
    check('SEARCH-order','Thứ tự','ID giảm dần',count($order)>1 && $order===$sorted);
    check('CREATE09','Login tài khoản mới','200',callApi('auth.php?action=login','POST',['login'=>$create['email'],'password'=>'Created@123'],'created')[0]===200);

    $no10 = [
        'name' => 'Bạn đọc No10 giữ nguyên',
        'email' => $created['email'],
        'type' => (string) $created['type'],
        'user_code' => $created['user_code'],
        'description' => $created['description'],
        'password' => '',
    ];
    $no10Validate = callApi('readers.php?action=validate&id='.$createdId,'POST',$no10);
    check('NO10-validate','Bỏ trống mật khẩu/ảnh','200',$no10Validate[0]===200
        && ($no10Validate[1]['data']['has_new_password']??true)===false);
    $no10Update = callApi('readers.php?action=update&id='.$createdId,'POST',$no10);
    $no10Row = userRow($createdId);
    check('NO10-keep','Giữ email/mật khẩu/avatar','200 + không đổi',$no10Update[0]===200
        && password_verify('Created@123',$no10Row['password'])
        && $no10Row['avatar']===$created['avatar']
        && $no10Row['name']===$no10['name']);
    $duplicate = array_replace($no10, ['email'=>$other['email'],'user_code'=>'GV001']);
    foreach (['validate','update'] as $action) {
        [$status, $data] = callApi('readers.php?action='.$action.'&id='.$createdId,'POST',$duplicate);
        check('NO10-duplicate-'.$action,'Trùng mã và email người khác','422 cả hai trường, không ghi',
            $status===422 && ($data['errors']['email']??'')==='Email đã được đăng ký.'
            && ($data['errors']['user_code']??'')==='ID đã tồn tại.' && userRow($createdId)===$no10Row);
    }
    $quoted = array_replace($no10, ['email'=>'"'.$prefix.'@reader"@example.test']);
    check('NO10-quoted-email','Email local-part trong dấu nháy','Validate và update giữ đúng email hợp lệ',
        callApi('readers.php?action=validate&id='.$createdId,'POST',$quoted)[0]===200
        && callApi('readers.php?action=update&id='.$createdId,'POST',$quoted)[0]===200
        && userRow($createdId)['email']===$quoted['email']);
    $wide = array_replace($no10, ['password'=>str_repeat('ệ',31).'1']);
    check('NO10-unicode','Đổi sang mật khẩu Unicode dài 32 ký tự','Hash không cắt đuôi',
        callApi('readers.php?action=update&id='.$createdId,'POST',$wide)[0]===200
        && password_verify($wide['password'], userRow($createdId)['password'])
        && !password_verify(str_repeat('ệ',31).'2', userRow($createdId)['password']));
    $no10Changed = $no10;
    $no10Changed['name'] = 'Bạn đọc No10 đã sửa';
    $no10Changed['password'] = 'lowercase1';
    $no10Changed['avatar'] = new CURLFile($gif,'image/gif','avatar.gif');
    $no10ChangedResponse = callApi('readers.php?action=update&id='.$createdId,'POST',$no10Changed);
    $no10ChangedRow = userRow($createdId);
    $avatars[] = $no10ChangedRow['avatar'];
    check('NO10-change','Đổi mật khẩu/ảnh','200 + đổi đúng',$no10ChangedResponse[0]===200
        && password_verify('lowercase1',$no10ChangedRow['password'])
        && $no10ChangedRow['avatar']!==$created['avatar']
        && is_file(dirname(__DIR__).'/final-api/web/avatar/'.$no10ChangedRow['avatar'])
        && !is_file(dirname(__DIR__).'/final-api/web/avatar/'.$created['avatar']));

    callApi('auth.php?action=login','POST',['login'=>$fixture['email'],'password'=>'Start@123'],'user');
    check('PROFILE01','Admin đọc profile','403',callApi('profile.php')[0]===403);
    check('PROFILE02','User profile id của người khác','Chỉ trả chính mình',callApi('profile.php?id='.$other['id'],'GET',null,'user')[1]['data']['id']===$fixture['id']);
    require_once dirname(__DIR__).'/final-api/app/common/api.php';
    require_once dirname(__DIR__).'/final-api/app/common/reader.php';
    require_once dirname(__DIR__).'/final-api/app/model/reader.php';
    $lockedProfile = fixture('profile-locked',2);
    foreach (['missing'=>0, 'pending'=>$pending['id'], 'locked'=>$lockedProfile['id']] as $case=>$invalidId) {
        $rejected = false;
        try {
            (new ReaderModel($pdo))->updateProfile($invalidId, 'Không được lưu', ['tmp_name'=>$gif,'extension'=>'gif']);
        } catch (ApiException $error) {
            $rejected = $error->status === 401;
        }
        check('PROFILE-reject-'.$case,'Hồ sơ không hoạt động trước khi lưu ảnh','401, rollback, tệp nguồn còn nguyên',
            $rejected && !$pdo->inTransaction() && is_file($gif));
    }
    $emptyName = callApi('profile.php','POST',['name'=>''],'user');
    $longName = callApi('profile.php','POST',['name'=>str_repeat('a',101)],'user');
    check('PROFILE03','Tên trống','Hãy nhập họ và tên.',$emptyName[0]===422 && ($emptyName[1]['errors']['name']??'')==='Hãy nhập họ và tên.');
    check('PROFILE24','Tên quá dài','Không nhập quá 100 ký tự.',$longName[0]===422 && ($longName[1]['errors']['name']??'')==='Không nhập quá 100 ký tự.');
    $malicious='<script>alert(1)</script>';
    $profileData=['name'=>$malicious,'id'=>$other['id'],'email'=>'attacker@example.test','type'=>'1','status'=>'2','avatar'=>new CURLFile($gif,'image/gif','avatar.gif')];
    check('PROFILE04','Đổi tên/avatar + id/email/role giả','200, chỉ chính mình',callApi('profile.php','POST',$profileData,'user')[0]===200);
    $updated=userRow($fixture['id']);$avatars[]=$updated['avatar'];
    check('PROFILE05','Field quyền/email không được sửa','Bất biến', $updated['email']===$fixture['email'] && (int)$updated['type']===2 && (int)$updated['status']===1 && userRow($other['id'])['name']==='Bạn đọc kiểm thử');
    check('PROFILE06','Header state','me tên mới',callApi('auth.php?action=me','GET',null,'user')[1]['data']['name']===$malicious);
    $passwordCases = [
        ['PROFILE16-current-empty', '', 'Changed@123', 'Changed@123', 'current_password', 'Hãy nhập mật khẩu hiện tại.'],
        ['PROFILE17-current-wrong', 'Wrong@123', 'Changed@123', 'Changed@123', 'current_password', 'Mật khẩu hiện tại không đúng.'],
        ['PROFILE18-new-empty', 'Start@123', '', '', 'password', 'Hãy nhập mật khẩu mới.'],
        ['PROFILE19-new-length', 'Start@123', 'a1', 'a1', 'password', 'Mật khẩu từ 8 đến 32 ký tự.'],
        ['PROFILE20-new-charset', 'Start@123', '12345678', '12345678', 'password', 'Mật khẩu phải có cả chữ và số.'],
        ['PROFILE21-new-same', 'Start@123', 'Start@123', 'Start@123', 'password', 'Mật khẩu mới phải khác mật khẩu hiện tại.'],
        ['PROFILE22-confirm-empty', 'Start@123', 'Changed@123', '', 'password_confirmation', 'Hãy nhập lại mật khẩu mới.'],
        ['PROFILE23-confirm-mismatch', 'Start@123', 'Changed@123', 'Other@123', 'password_confirmation', 'Mật khẩu nhập lại không khớp.'],
    ];
    foreach ($passwordCases as [$case, $current, $password, $confirmation, $field, $expected]) {
        $result = callApi('profile.php?action=change_password','POST',[
            'current_password' => $current,
            'password' => $password,
            'password_confirmation' => $confirmation,
        ],'user');
        check($case,$field.' đúng thông báo',$expected,$result[0]===422 && ($result[1]['errors'][$field]??'')===$expected);
    }
    $kept = callApi('profile.php','POST',['name'=>'Bạn đọc kiểm thử'],'user');
    check('PROFILE14','Không chọn ảnh mới','Giữ ảnh', $kept[0]===200 && $updated['avatar'] && userRow($fixture['id'])['avatar']===$updated['avatar']);
    $lowercaseChange = callApi('profile.php?action=change_password','POST',[
        'current_password'=>'Start@123','password'=>'lowercase1','password_confirmation'=>'lowercase1'
    ],'user');
    check('PROFILE25','Mật khẩu chữ thường + số','200',$lowercaseChange[0]===200);
    check('PROFILE26','Đăng nhập mật khẩu chữ thường + số','200',
        callApi('auth.php?action=login','POST',['login'=>$fixture['email'],'password'=>'lowercase1'],'profile-lowercase')[0]===200);
    check('PROFILE27','Khôi phục mật khẩu fixture','200',callApi('profile.php?action=change_password','POST',[
        'current_password'=>'lowercase1','password'=>'Start@123','password_confirmation'=>'Start@123'
    ],'user')[0]===200);
    $replaced = callApi('profile.php','POST',$profileData,'user');
    $avatars[] = $newAvatar = userRow($fixture['id'])['avatar'];
    clearstatcache();
    check('PROFILE15','Thay ảnh','Xóa đúng ảnh cũ', $replaced[0]===200 && $newAvatar!==$updated['avatar']
        && is_file(dirname(__DIR__).'/final-api/web/avatar/'.$newAvatar)
        && !is_file(dirname(__DIR__).'/final-api/web/avatar/'.$updated['avatar']));
    check('PROFILE07','Mật khẩu hiện tại sai','422',callApi('profile.php?action=change_password','POST',['current_password'=>'Wrong@123','password'=>'Changed@123','password_confirmation'=>'Changed@123'],'user')[0]===422);
    $invalidPassword = str_repeat('a', 8);
    $invalidChange = ['current_password'=>'Start@123', 'password'=>$invalidPassword, 'password_confirmation'=>$invalidPassword];
    $invalidResult = callApi('profile.php?action=change_password','POST',$invalidChange,'user');
    check('PROFILE08','Mật khẩu mới thiếu số','422 tại trường password',
        $invalidResult[0]===422 && $invalidResult[1]['errors']===['password'=>'Mật khẩu phải có cả chữ và số.']);
    check('PROFILE09','Mật khẩu không đổi','422',callApi('profile.php?action=change_password','POST',['current_password'=>'Start@123','password'=>'Start@123','password_confirmation'=>'Start@123'],'user')[0]===422);
    $oldCookie=file_get_contents($dir.'/user.cookies');
    callApi('auth.php?action=login','POST',['login'=>$fixture['email'],'password'=>'Start@123'],'second');
    check('PROFILE10','Đổi mật khẩu thật','200 + quay session ID',callApi('profile.php?action=change_password','POST',['current_password'=>'Start@123','password'=>'Changed@123','password_confirmation'=>'Changed@123'],'user')[0]===200 && $oldCookie!==file_get_contents($dir.'/user.cookies'));
    check('PROFILE11','Password cũ','401',callApi('auth.php?action=login','POST',['login'=>$fixture['email'],'password'=>'Start@123'],'guest')[0]===401);
    check('PROFILE13','Phiên khác sau đổi mật khẩu','401',callApi('auth.php?action=me','GET',null,'second')[0]===401);
    check('PROFILE12','Password mới','200',callApi('auth.php?action=login','POST',['login'=>$fixture['email'],'password'=>'Changed@123'],'user')[0]===200);

    $unicode = str_repeat('ệ', 31).'1';
    $change = callApi('profile.php?action=change_password','POST',[
        'current_password'=>'Changed@123','password'=>$unicode,'password_confirmation'=>$unicode
    ],'user');
    check('PROFILE-unicode','32 ký tự Unicode','Không cắt ở byte 72', $change[0]===200
        && callApi('auth.php?action=login','POST',['login'=>$fixture['email'],'password'=>str_repeat('ệ',31).'2'],'unicode')[0]===401
        && callApi('auth.php?action=login','POST',['login'=>$fixture['email'],'password'=>$unicode],'unicode')[0]===200);
    check('PROFILE-restore','Đổi lại bằng mật khẩu Unicode','200',callApi('profile.php?action=change_password','POST',[
        'current_password'=>$unicode,'password'=>'Changed@123','password_confirmation'=>'Changed@123'
    ],'user')[0]===200);
    $known=callApi('auth.php?action=forgot_password','POST',['email'=>$fixture['email']],'forgot');
    $unknown=callApi('auth.php?action=forgot_password','POST',['email'=>$prefix.'-missing@example.test'],'forgot');
    check('FORGOT01','Email có/không tồn tại','Cùng thông báo', $known[0]===200 && $known[1]['message']===$unknown[1]['message'] && (int)userRow($fixture['id'])['reset_requested']===1);
    check('FORGOT05','Thời điểm yêu cầu','Đã lưu, chưa đổi hash',userRow($fixture['id'])['reset_requested_at']!==null
        && password_verify('Changed@123', userRow($fixture['id'])['password']));
    $forgotEmpty = callApi('auth.php?action=forgot_password','POST',['email'=>''],'forgot-empty');
    $forgotFormat = callApi('auth.php?action=forgot_password','POST',['email'=>'bad'],'forgot-format');
    check('FORGOT06','Email trống','Hãy nhập email.',$forgotEmpty[0]===422 && ($forgotEmpty[1]['errors']['email']??'')==='Hãy nhập email.');
    check('FORGOT07','Email sai định dạng','Email không đúng định dạng.',$forgotFormat[0]===422 && ($forgotFormat[1]['errors']['email']??'')==='Email không đúng định dạng.');
    $boundaryEmail = str_repeat('a',60).'@'.str_repeat('b',34).'.test';
    $boundaryForgot = callApi('auth.php?action=forgot_password','POST',['email'=>' '.$boundaryEmail.' '],'forgot-boundary');
    check('FORGOT-boundary','Email đúng 100 ký tự sau trim','Cùng thông báo với email tồn tại',
        $boundaryForgot[0]===200 && $boundaryForgot[1]['message']===$known[1]['message']);
    $longEmail = str_repeat('a',60).'@'.str_repeat('b',35).'.test';
    $longForgot = callApi('auth.php?action=forgot_password','POST',['email'=>$longEmail],'forgot-long');
    check('FORGOT02','Email 101 ký tự đúng định dạng','422 tại trường email',
        $longForgot[0]===422 && ($longForgot[1]['errors']['email']??'')==='Không nhập quá 100 ký tự.');
    for ($attempt=0; $attempt<6; $attempt++) {
        $invalidForgot = callApi('auth.php?action=forgot_password','POST',['email'=>$longEmail],'forgot-invalid');
    }
    check('FORGOT-invalid-quota','Email quá dài không tiêu tốn hạn mức','Sau sáu lần sai vẫn nhận yêu cầu hợp lệ',
        $invalidForgot[0]===422
        && callApi('auth.php?action=forgot_password','POST',['email'=>$boundaryEmail],'forgot-invalid')[0]===200);
    check('FORGOT03','Email chưa kích hoạt','Không bật cờ',callApi('auth.php?action=forgot_password','POST',['email'=>$pending['email']],'forgot')[0]===200 && (int)userRow($pending['id'])['reset_requested']===0);
    $pdo->prepare('UPDATE users SET reset_requested_at=NOW()-INTERVAL 1 HOUR WHERE id=?')->execute([$fixture['id']]);
    $previous = userRow($fixture['id'])['reset_requested_at'];
    callApi('auth.php?action=forgot_password','POST',['email'=>$fixture['email']],'forgot');
    $fifth=callApi('auth.php?action=forgot_password','POST',['email'=>$fixture['email']],'forgot');
    $sixth=callApi('auth.php?action=forgot_password','POST',['email'=>$fixture['email']],'forgot');
    check('FORGOT04','Lần thứ 6 trong 10 phút','Cập nhật lại thời điểm, sau đó 429',
        $fifth[0]===200 && userRow($fixture['id'])['reset_requested_at']>$previous
        && $sixth[0]===429 && $sixth[1]['message']==='Vui lòng thử lại sau.');
    check('RESET01','Filter reset requests','Bao gồm yêu cầu mới',in_array($fixture['id'],array_column(callApi('readers.php?reset_requested=1')[1]['data']['items'],'id'),true));
    $oldHash=userRow($fixture['id'])['password'];
    $config['port']=1;file_put_contents($configPath,'<?php return '.var_export($config,true).';');
    check('RESET02','SMTP lỗi','503 + rollback hash/cờ',callApi('readers.php?action=reset_password','POST',['id'=>$fixture['id']])[0]===503 && userRow($fixture['id'])['password']===$oldHash && (int)userRow($fixture['id'])['reset_requested']===1);
    file_put_contents($configPath,$originalConfig);
    $reset=callApi('readers.php?action=reset_password','POST',['id'=>$fixture['id']]);
    check('RESET03','Reset gửi SMTP local','200 + cờ tắt + hash mới', $reset[0]===200 && (int)userRow($fixture['id'])['reset_requested']===0 && userRow($fixture['id'])['password']!==$oldHash);
    check('RESET07','Phiên cũ sau reset','401',callApi('auth.php?action=me','GET',null,'user')[0]===401);
    $messages=json_decode(file_get_contents('http://127.0.0.1:8025/api/v1/messages'),true);$resetPassword=null;
    foreach($messages['messages']??[] as $item) if(($item['To'][0]['Address']??'')===$fixture['email']) {
        $mail=json_decode(file_get_contents('http://127.0.0.1:8025/api/v1/message/'.$item['ID']),true);
        if(preg_match('/Mật khẩu mới: ([^\r\n]+)/u',$mail['Text']??'',$match)) $resetPassword=$match[1];
    }
    check('RESET04','Mật khẩu email sinh ngẫu nhiên','10 ký tự, hash đúng, API không lộ',is_string($resetPassword)&&preg_match('/^(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9])[A-Za-z0-9]{10}$/D',$resetPassword)===1&&password_verify($resetPassword,userRow($fixture['id'])['password'])&&!str_contains(json_encode($reset[1]),$resetPassword));
    check('RESET05','Xử lý reset lặp','409',callApi('readers.php?action=reset_password','POST',['id'=>$fixture['id']])[0]===409);
    check('RESET06','Login password được gửi','200',callApi('auth.php?action=login','POST',['login'=>$fixture['email'],'password'=>$resetPassword],'user')[0]===200);

    $stmt=$pdo->prepare('INSERT INTO book_transactions (book_id,user_id,borrowed_date,return_plan_date,lend_admin_id) VALUES (1,?,CURDATE(),CURDATE(),1)');$stmt->execute([$other['id']]);
    check('DELETE01','Bạn đọc đang mượn','409',callApi('readers.php?id='.$other['id'],'DELETE')[0]===409);
    $stmt=$pdo->prepare('UPDATE book_transactions SET return_actual_date=CURDATE() WHERE user_id=?');$stmt->execute([$other['id']]);
    check('DELETE02','Bạn đọc có lịch sử đã trả','409',callApi('readers.php?id='.$other['id'],'DELETE')[0]===409);
    check('DELETE03','Bạn đọc mới chưa có lịch sử','200 + xóa avatar',callApi('readers.php?id='.$createdId,'DELETE')[0]===200 && !userRow($createdId));
    clearstatcache();check('DELETE04','Avatar sau xóa','Không còn ảnh cập nhật ở No10',!is_file(dirname(__DIR__).'/final-api/web/avatar/'.$no10ChangedRow['avatar']));
    check('BREG01','Admin GET categories','200',callApi('categories.php')[0]===200);
    check('BREG02','User GET categories','403',callApi('categories.php','GET',null,'user')[0]===403);
    $batch=fixture('batch',0);$stmt=$pdo->prepare('UPDATE users SET created=NOW()-INTERVAL 2 DAY WHERE id=?');$stmt->execute([$batch['id']]);
    $command=[PHP_BINARY,dirname(__DIR__).'/final-api/batch/delete_inactive_users.php','--dry-run','--id='.$batch['id']];
    $process=proc_open($command,[1=>['pipe','w'],2=>['pipe','w']],$pipes);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$code=proc_close($process);
    check('BATCH01','Dry run ID fixture hết hạn','Giữ nguyên DB',$code===0 && str_contains($out,'matched 1 users') && (bool)userRow($batch['id']));
    $command[2]='--apply';$process=proc_open($command,[1=>['pipe','w'],2=>['pipe','w']],$pipes);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$code=proc_close($process);
    check('BATCH02','Apply chỉ ID fixture hết hạn','Xóa 1 fixture',$code===0 && str_contains($out,'deleted 1 users') && !userRow($batch['id']));
    $category=['code'=>'MA'.strtoupper(bin2hex(random_bytes(3))),'name'=>$prefix,'sort_order'=>1];
    check('BREG03','No3 validate','200',callApi('categories.php?action=validate','POST',$category)[0]===200);
    $categoryResponse=callApi('categories.php','POST',$category);$categoryId=$categoryResponse[1]['data']['id']??0;
    check('BREG04','No3 create','201',$categoryResponse[0]===201);
    check('BREG05','No2 delete','200',callApi('categories.php?id='.$categoryId,'DELETE')[0]===200);
    callApi('auth.php?action=logout','POST',[],'user');check('AUTH02','Profile sau logout','401',callApi('profile.php','GET',null,'user')[0]===401);
} finally {
    file_put_contents($configPath,$originalConfig);
    if($ids) {
        $marks=implode(',',array_fill(0,count($ids),'?'));
        $stmt=$pdo->prepare('DELETE FROM book_transactions WHERE user_id IN ('.$marks.')');$stmt->execute($ids);
    }
    $stmt=$pdo->prepare('DELETE FROM users WHERE email LIKE ?');$stmt->execute([$prefix.'-%@example.test']);
    $stmt=$pdo->prepare('DELETE FROM categories WHERE name=?');$stmt->execute([$prefix]);
    foreach($avatars as $name) { $path=dirname(__DIR__).'/final-api/web/avatar/'.$name;clearstatcache();if(is_file($path)) unlink($path); }
    $messages=json_decode(file_get_contents('http://127.0.0.1:8025/api/v1/messages'),true);$mailIds=[];
    foreach($messages['messages']??[] as $item) if(str_starts_with($item['To'][0]['Address']??'',$prefix.'-')) $mailIds[]=$item['ID'];
    if($mailIds) { $ch=curl_init('http://127.0.0.1:8025/api/v1/messages');curl_setopt_array($ch,[CURLOPT_CUSTOMREQUEST=>'DELETE',CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['Content-Type: application/json'],CURLOPT_POSTFIELDS=>json_encode(['IDs'=>$mailIds])]);curl_exec($ch);unset($ch); }
    foreach(glob($dir.'/*') as $path) unlink($path);rmdir($dir);
}
file_put_contents(dirname(__DIR__).'/.runtime/member-a-results.json',json_encode($results,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
exit(count(array_filter($results,fn($row)=>$row['status']==='FAIL'))?1:0);
