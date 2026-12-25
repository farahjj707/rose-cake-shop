<?php
function smtp_read($fp): string {
    $data = '';
    while ($line = fgets($fp, 515)) {
        $data .= $line;
        if (isset($line[3]) && $line[3] === ' ') break;
    }
    return $data;
}
function smtp_cmd($fp, string $cmd, array $okCodes): string {
    fwrite($fp, $cmd . "\r\n");
    $resp = smtp_read($fp);
    $code = (int)substr($resp, 0, 3);
    if (!in_array($code, $okCodes, true)) throw new Exception("SMTP error after $cmd: $resp");
    return $resp;
}
function send_reset_code_email(string $toEmail, string $toName, string $code): bool {
    require __DIR__ . '/smtp_config.php';
    if (str_contains($SMTP_USER, 'PUT_YOUR') || str_contains($SMTP_PASS, 'PUT_')) {
        throw new Exception('SMTP is not configured. Edit smtp_config.php first.');
    }
    $fp = stream_socket_client("ssl://{$SMTP_HOST}:{$SMTP_PORT}", $errno, $errstr, 30);
    if (!$fp) throw new Exception("SMTP connection failed: $errstr ($errno)");
    smtp_read($fp);
    smtp_cmd($fp, 'EHLO localhost', [250]);
    smtp_cmd($fp, 'AUTH LOGIN', [334]);
    smtp_cmd($fp, base64_encode($SMTP_USER), [334]);
    smtp_cmd($fp, base64_encode($SMTP_PASS), [235]);
    smtp_cmd($fp, 'MAIL FROM:<' . $SMTP_FROM_EMAIL . '>', [250]);
    smtp_cmd($fp, 'RCPT TO:<' . $toEmail . '>', [250, 251]);
    smtp_cmd($fp, 'DATA', [354]);
    $subject = 'Your Rosé password reset code';
    $html = "<div style='font-family:Poppins,Arial,sans-serif;background:#fff5f8;padding:25px;border-radius:18px'>"
          . "<h2 style='color:#d94b78'>Rosé Password Reset</h2>"
          . "<p>Hello " . htmlspecialchars($toName) . ",</p>"
          . "<p>Your confirmation code is:</p>"
          . "<div style='font-size:32px;font-weight:bold;letter-spacing:8px;color:#d94b78;background:white;padding:18px;border-radius:14px;text-align:center'>" . $code . "</div>"
          . "<p>This code expires in 10 minutes.</p></div>";
    $headers = [];
    $headers[] = 'From: ' . $SMTP_FROM_NAME . ' <' . $SMTP_FROM_EMAIL . '>';
    $headers[] = 'To: ' . $toName . ' <' . $toEmail . '>';
    $headers[] = 'Subject: ' . $subject;
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-Type: text/html; charset=UTF-8';
    $message = implode("\r\n", $headers) . "\r\n\r\n" . $html . "\r\n.";
    smtp_cmd($fp, $message, [250]);
    smtp_cmd($fp, 'QUIT', [221]);
    fclose($fp);
    return true;
}
?>
