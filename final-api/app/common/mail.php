<?php
declare(strict_types=1);

// Gửi SMTP bằng libcurl có sẵn trong PHP; không tự triển khai giao thức SMTP.
function send_activation_email(string $email, string $name, string $token): void
{
    $path = __DIR__ . '/mail.local.php';
    if (!is_file($path) || !extension_loaded('curl')) {
        throw new RuntimeException('SMTP chưa được cấu hình.');
    }
    $config = require $path;
    $host = $config['host'] ?? '';
    $encryption = $config['encryption'] ?? 'tls';
    if (!is_string($host) || !preg_match('/^[a-zA-Z0-9.-]+$/D', $host)
        || !in_array($encryption, ['none', 'tls', 'ssl'], true)
        || ($encryption === 'none' && !in_array($host, ['127.0.0.1', 'localhost'], true))) {
        throw new RuntimeException('Cấu hình SMTP không hợp lệ.');
    }
    $from = $config['from_email'] ?? '';
    $url = $config['activation_url'] ?? '';
    if (!filter_var($from, FILTER_VALIDATE_EMAIL) || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || preg_match('/[\r\n]/', $from . $email)
        || !filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_QUERY) !== null
        || parse_url($url, PHP_URL_FRAGMENT) !== null
        || (parse_url($url, PHP_URL_SCHEME) !== 'https' && !in_array(parse_url($url, PHP_URL_HOST), ['localhost', '127.0.0.1'], true))) {
        throw new RuntimeException('Cấu hình email hoặc URL kích hoạt không hợp lệ.');
    }
    $link = $url . '?token=' . rawurlencode($token);
    $body = "Xin chào $name,\n\nBạn vừa đăng ký tài khoản thư viện bằng email này.\n"
        . "Bấm vào liên kết sau để kích hoạt tài khoản (hiệu lực 24 giờ):\n$link\n\n"
        . "Nếu bạn không đăng ký, hãy bỏ qua email này.\n";
    $encodeHeader = fn(string $text): string => '=?UTF-8?B?' . base64_encode($text) . '?=';
    $message = 'From: ' . $encodeHeader($config['from_name'] ?? 'Quản lý thư viện') . ' <' . $from . ">\r\n"
        . 'To: <' . $email . ">\r\n"
        . 'Subject: ' . $encodeHeader('[Quản lý thư viện] Kích hoạt tài khoản') . "\r\n"
        . 'Date: ' . date(DATE_RFC2822) . "\r\n"
        . 'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . substr(strrchr($from, '@'), 1) . ">\r\n"
        . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($body), 76, "\r\n");
    $stream = fopen('php://temp', 'w+');
    fwrite($stream, $message);
    rewind($stream);
    $ch = curl_init(($encryption === 'ssl' ? 'smtps' : 'smtp') . '://' . $host . ':' . (int) ($config['port'] ?? 587));
    try {
        curl_setopt_array($ch, [
            CURLOPT_MAIL_FROM => $from, CURLOPT_MAIL_RCPT => [$email],
            CURLOPT_UPLOAD => true, CURLOPT_INFILE => $stream, CURLOPT_INFILESIZE => strlen($message),
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        if ($encryption !== 'none') curl_setopt($ch, CURLOPT_USE_SSL, CURLUSESSL_ALL);
        if (!empty($config['username'])) {
            curl_setopt($ch, CURLOPT_USERNAME, $config['username']);
            curl_setopt($ch, CURLOPT_PASSWORD, $config['password'] ?? '');
        }
        if (curl_exec($ch) === false) throw new RuntimeException('SMTP delivery failed: ' . curl_errno($ch));
    } finally {
        curl_close($ch);
        fclose($stream);
    }
}
