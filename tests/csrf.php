<?php
// Dùng cùng cookie engine của request đích, không lưu token ra log.
function test_csrf_headers($ch, string $base, array $headers): array
{
    curl_setopt_array($ch,[CURLOPT_URL=>$base.'/app/controller/auth.php?action=csrf',CURLOPT_CUSTOMREQUEST=>'GET',CURLOPT_RETURNTRANSFER=>true]);
    $raw=curl_exec($ch);
    if($raw===false) throw new RuntimeException('Không lấy được CSRF token.');
    $response=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
    if(!isset($response['data']['csrf_token'])) throw new RuntimeException('CSRF endpoint thất bại.');
    return [...$headers,'X-CSRF-Token: '.$response['data']['csrf_token']];
}
