<?php
declare(strict_types=1);
// Chạy hai PHP server độc lập trên 8086/8087 với cùng fixture và Mailpit.
// --t5 kiểm tra thêm API nhánh C được phục vụ riêng trên 8088.
if (PHP_SAPI !== 'cli') exit(1);
require_once dirname(__DIR__, 2).'/final-api/app/common/db.php';
require_once __DIR__.'/../csrf.php';
$db = db();
$mail = require getenv('LIBRARY_MAIL_CONFIG');
if (!getenv('LIBRARY_DB_CONFIG') || !preg_match('/^quan_ly_thu_vien_test_a_\d{8}_\d{6}$/D', $db->query('SELECT DATABASE()')->fetchColumn())
    || !in_array((int)$db->query('SELECT @@port')->fetchColumn(), [3307,3317], true)
    || $mail['host'] !== '127.0.0.1' || $mail['port'] !== 1025) {
    throw new RuntimeException('Chỉ dùng fixture và Mailpit.');
}
$errors = 0;
function verify(string $name, bool $ok): void {
    global $errors;
    if (!$ok) $errors++;
    echo $name.($ok ? ": PASS\n" : ": FAIL\n");
}

function prepareRequest(array $client, string $path, ?array $body): CurlHandle {
    [$ch, $port] = $client;
    $base = "http://127.0.0.1:$port";
    curl_reset($ch);
    curl_setopt_array($ch,[CURLOPT_COOKIEFILE=>'', CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>15]);
    if ($body !== null) {
        $headers = test_csrf_headers($ch,$base,['Content-Type: application/json']);
        curl_setopt_array($ch,[CURLOPT_CUSTOMREQUEST=>'POST', CURLOPT_HTTPHEADER=>$headers,
            CURLOPT_POSTFIELDS=>json_encode($body,JSON_THROW_ON_ERROR)]);
    }
    curl_setopt($ch,CURLOPT_URL,$base.'/app/controller/'.$path);
    return $ch;
}

function request(array $client, string $path, ?array $body=null): array {
    $ch = prepareRequest($client,$path,$body);
    $result = json_decode(curl_exec($ch),true,512,JSON_THROW_ON_ERROR);
    if ($result['code'] !== curl_getinfo($ch,CURLINFO_HTTP_CODE)) throw new RuntimeException('Sai mã HTTP.');
    return $result;
}

function sessionFor(int $port, string $login, string $password): array {
    $client = [curl_init(),$port];
    if (request($client,'auth.php?action=login',compact('login','password'))['code'] !== 200) {
        throw new RuntimeException('Server không dùng cùng fixture.');
    }
    return $client;
}

function race(array $clients, string $path, array $bodies): array {
    $multi = curl_multi_init();
    foreach ($clients as $i=>$client) {
        $ch = prepareRequest($client,$path,$bodies[$i]);
        curl_multi_add_handle($multi,$ch);
    }
    do {
        if (curl_multi_exec($multi,$running)!==CURLM_OK) throw new RuntimeException('Lỗi curl_multi.');
        if ($running) curl_multi_select($multi,0.2);
    } while ($running);
    $codes=[];
    foreach ($clients as [$ch]) {
        $codes[]=curl_getinfo($ch,CURLINFO_HTTP_CODE);
        curl_multi_remove_handle($multi,$ch);
    }
    sort($codes);
    echo 'HTTP '.implode('/',$codes)."\n";
    return $codes;
}

$tag = 'rv'.bin2hex(random_bytes(4));
$secret = bin2hex(random_bytes(12));
$hash = password_hash($secret,PASSWORD_DEFAULT);
$users = $admins = $books = [];
try {
    foreach ([1,2,2,2,1,2] as $i=>$type) {
        $emails[$i]="$tag-$i@acceptance.test";
        $db->prepare('INSERT INTO users (name,email,password,type,status) VALUES (?,?,?,?,1)')
            ->execute([$tag,$emails[$i],$hash,$type]);
        $users[]=(int)$db->lastInsertId();
    }
    foreach ([8086,8087] as $i=>$port) {
        $db->prepare('INSERT INTO admins (login_id,password,actived_flag) VALUES (?,?,1)')->execute([$tag.$i,$hash]);
        $admins[]=(int)$db->lastInsertId();
        $staff[]=sessionFor($port,$tag.$i,$secret);
    }
    for ($i=0; $i<12; $i++) {
        $db->prepare('INSERT INTO books (name,category_id,author,quantity) VALUES (?,1,?,?)')
            ->execute([$tag.$i,$tag,$i===0?1:8]);
        $books[]=(int)$db->lastInsertId();
    }
    $admin=$staff[0];
    $owner=sessionFor(8086,$emails[0],$secret);
    $other=sessionFor(8087,$emails[1],$secret);
    $borrow='loans.php?action=borrow';
    $payload=fn($u,$b)=>['user_id'=>$users[$u],'book_id'=>$books[$b]];
    $stock=fn($b)=>request($admin,'books.php?id='.$books[$b])['data']['available_count'];
    $loans=fn($u)=>(int)$db->query("SELECT COUNT(*) FROM book_transactions WHERE user_id=$users[$u] AND return_actual_date IS NULL")->fetchColumn();
    $renew=fn($client,$id)=>request($client,'loans.php?action=renew',compact('id'))['code'];

    $db->prepare('UPDATE users SET reset_requested=1,reset_requested_at=NOW() WHERE id=?')->execute([$users[5]]);
    $codes=race($staff,'readers.php?action=reset_password',array_fill(0,2,['id'=>$users[5]]));
    $messages=json_decode(file_get_contents('http://127.0.0.1:8025/api/v1/messages'),true,512,JSON_THROW_ON_ERROR);
    $sent=array_filter($messages['messages'],fn($m)=>$m['To'][0]['Address']===$emails[5]);
    $state=$db->query("SELECT auth_version,reset_requested FROM users WHERE id=$users[5]")->fetch();
    verify('A-reset-race',$codes===[200,409] && count($sent)===1 && (int)$state['auth_version']===2 && !(int)$state['reset_requested']);
    verify('A-roles',request($owner,'loans.php')['code']===403 && request($owner,'ledger_history.php')['code']===403
        && request($owner,$borrow,$payload(0,0))['code']===403 && request($admin,'profile.php')['code']===403);

    $cliOnly=curl_init('http://127.0.0.1:8086/batch/delete_inactive_users.php');
    curl_setopt_array($cliOnly,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>5]);
    verify('A-batch-http',curl_exec($cliOnly)==='' && curl_getinfo($cliOnly,CURLINFO_HTTP_CODE)===404);
    $codes=race($staff,$borrow,[$payload(1,0),$payload(2,0)]);
    verify('C-last-copy',$codes===[201,409] && $loans(1)+$loans(2)===1 && $stock(0)===0);
    verify('C-empty',request($admin,$borrow,$payload(0,0))['code']===409 && $loans(0)===0 && $stock(0)===0);
    // ID thủ thư không tồn tại buộc INSERT lỗi khóa ngoại và rollback.
    require_once dirname(__DIR__,2).'/final-api/app/model/loan.php';
    $rolledBack=false;
    try {
        (new LoanModel($db))->borrow($books[1],$users[0],0,null);
    } catch (PDOException $failure) {
        $rolledBack=$failure->getCode()==='23000' && !$db->inTransaction();
    }
    verify('C-rollback',$rolledBack && $loans(0)===0 && $stock(1)===8);
    $row=request($admin,$borrow,$payload(0,1))['data'];
    $id=$row['id'];
    $days=fn($r)=>(new DateTimeImmutable($r['borrowed_date']))->diff(new DateTimeImmutable($r['return_plan_date']))->days;
    verify('C-teacher-days',$days($row)===30 && $stock(1)===7);
    verify('C-wrong-owner',$renew($other,$id)===403 && $stock(1)===7);
    verify('C-renew',$renew($owner,$id)===200 && $stock(1)===7
        && (int)$db->query("SELECT DATEDIFF(return_plan_date,borrowed_date) FROM book_transactions WHERE id=$id")->fetchColumn()===37);
    verify('C-renew-limit',$renew($owner,$id)===409 && $stock(1)===7);
    verify('C-return',request($admin,'loans.php?action=return',compact('id'))['code']===200 && $stock(1)===8);
    verify('C-return-twice',request($admin,'loans.php?action=return',compact('id'))['code']===409 && $stock(1)===8);
    verify('C-renew-returned',$renew($owner,$id)===409 && $stock(1)===8);
    foreach ([3=>5,4=>10] as $user=>$max) {
        $ok=true;
        for ($i=1; $i<=$max; $i++) {
            $before=$stock($i);
            $row=request($admin,$borrow,$payload($user,$i));
            $ok=$ok && $row['code']===201 && $days($row['data'])===($max===5?14:30) && $stock($i)===$before-1;
        }
        $before=$stock(11);
        verify("C-limit-$max",$ok && request($admin,$borrow,$payload($user,11))['code']===409
            && $loans($user)===$max && $stock(11)===$before);
    }
    $student=sessionFor(8086,$emails[3],$secret);
    $studentLoan=$db->query("SELECT id FROM book_transactions WHERE user_id=$users[3] ORDER BY id LIMIT 1")->fetchColumn();
    verify('C-student-renew',$renew($student,$studentLoan)===200 && $renew($student,$studentLoan)===409
        && (int)$db->query("SELECT DATEDIFF(return_plan_date,borrowed_date) FROM book_transactions WHERE id=$studentLoan")->fetchColumn()===21);
    $row=request($admin,$borrow,$payload(0,1))['data'];
    $before=$stock(1);
    $attempt=request($admin,$borrow,$payload(0,1));
    echo 'duplicate HTTP '.$attempt['code'].', stock '.$before.' -> '.$stock(1)."\n";
    verify('C-duplicate',$attempt['code']===409 && $loans(0)===1 && $stock(1)===$before);
    $db->exec("UPDATE book_transactions SET borrowed_date=CURDATE()-INTERVAL 32 DAY,return_plan_date=CURDATE()-INTERVAL 2 DAY WHERE id=".$row['id']);
    verify('C-renew-overdue',$renew($owner,$row['id'])===409);
    $before=$stock(2);
    $open=$loans(0);
    $attempt=request($admin,$borrow,$payload(0,2));
    echo 'overdue HTTP '.$attempt['code'].', stock '.$before.' -> '.$stock(2)."\n";
    verify('C-overdue',$attempt['code']===409 && $loans(0)===$open && $stock(2)===$before);
    foreach (['user'=>$users[0],'book'=>$books[1]] as $mode=>$key) {
        $history=request($admin,"ledger_history.php?mode=$mode&".$mode."_id=$key")['data']['items'];
        $stats=$db->query("SELECT COUNT(*),SUM(return_actual_date IS NULL),SUM(IF(return_actual_date>return_plan_date,1,0)) FROM book_transactions WHERE ".$mode."_id=$key")->fetch(PDO::FETCH_NUM);
        verify("C-history-$mode",count($history)===1 && array_map('intval',$stats)===array_map(fn($k)=>$history[0][$k],['loan_count','active_count','late_return_count']));
    }
    // Tham số đề xuất để kiểm tra bộ lọc chưa có hợp đồng API.
    foreach (['1-3'=>[1,3],'4-7'=>[4,7],'8-14'=>[8,14],'15+'=>[15,99999]] as $group=>[$min,$max]) {
        $expected=$db->query("SELECT id FROM book_transactions WHERE return_actual_date IS NULL AND DATEDIFF(CURDATE(),return_plan_date) BETWEEN $min AND $max")->fetchAll(PDO::FETCH_COLUMN);
        $page=request($admin,'loans.php?status=overdue&per_page=20&overdue_group='.rawurlencode($group))['data'];
        $actual=array_column($page['items'],'id');
        sort($expected); sort($actual);
        echo "group $group expected ".count($expected).', total '.$page['pagination']['total']."\n";
        verify("C-group-$group",$expected && $expected===$actual);
    }
    if (in_array('--t5',$argv,true)) {
        $reader=sessionFor(8088,$emails[0],$secret);
        $manager=sessionFor(8088,$tag.'0',$secret);
        foreach (['open'=>'IS NULL','returned'=>'IS NOT NULL'] as $status=>$clause) {
            $expected=$db->query("SELECT id FROM book_transactions WHERE user_id=$users[0] AND return_actual_date $clause")->fetchAll(PDO::FETCH_COLUMN);
            $actual=array_column(request($reader,"my_loans.php?status=$status&user_id=$users[1]")['data']['items'],'id');
            sort($expected); sort($actual);
            verify("T5-owner-$status",$expected && $expected===$actual);
        }
        $stats=request($manager,'dashboard.php')['data'];
        $counts=$db->query('SELECT COUNT(*),SUM(quantity) FROM books')->fetch(PDO::FETCH_NUM);
        $loansToday=$db->query('SELECT COUNT(*),SUM(return_plan_date<CURDATE()),SUM(return_plan_date BETWEEN CURDATE() AND CURDATE()+INTERVAL 3 DAY) FROM book_transactions WHERE return_actual_date IS NULL')->fetch(PDO::FETCH_NUM);
        verify('T5-dashboard',array_map('intval',array_merge($counts,$loansToday))===array_map(fn($k)=>$stats[$k],['books','copies','open','overdue','due']));
        verify('T5-roles',request($reader,'dashboard.php')['code']===403 && request($manager,'my_loans.php')['code']===403);
    }
} finally {
    foreach (['book_transactions.user_id'=>$users,'users.id'=>$users,'admins.id'=>$admins,'books.id'=>$books] as $field=>$keys) {
        if (!$keys) continue;
        [$table,$column]=explode('.',$field);
        $marks=implode(',',array_fill(0,count($keys),'?'));
        $db->prepare("DELETE FROM $table WHERE $column IN ($marks)")->execute($keys);
    }
}
exit($errors ? 1 : 0);
