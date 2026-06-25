<?php

require_once __DIR__ . '/settings.php';

function petrova_mail_log(string $message): void
{
    $dir = dirname(__DIR__) . '/storage/logs';
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    $line = preg_replace('/\s+/', ' ', trim($message));
    file_put_contents($dir . '/mail_errors.log', date('c') . ' ' . $line . PHP_EOL, FILE_APPEND | LOCK_EX);
}

function petrova_mail_address_valid(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && !preg_match('/[\r\n]/', $email);
}

function petrova_smtp_read($stream): string
{
    $response = '';
    while (($line = fgets($stream, 1024)) !== false) {
        $response .= $line;
        if (strlen($line) < 4 || $line[3] !== '-') break;
    }
    return $response;
}

function petrova_smtp_command($stream, string $command, array $codes): string
{
    if ($command !== '') fwrite($stream, $command . "\r\n");
    $response = petrova_smtp_read($stream);
    if (!in_array(substr($response, 0, 3), $codes, true)) {
        throw new RuntimeException('SMTP command failed: ' . trim($response));
    }
    return $response;
}

function petrova_smtp_send(string $to, string $subject, string $body, array $settings): bool
{
    $host = trim((string)($settings['smtp_host'] ?? ''));
    $port = (int)($settings['smtp_port'] ?? 587);
    $from = trim((string)($settings['smtp_from_email'] ?? $settings['contact_email'] ?? ''));
    if ($host === '' || !petrova_mail_address_valid($to) || !petrova_mail_address_valid($from)) return false;

    $transportHost = $port === 465 ? 'ssl://' . $host : $host;
    $stream = @stream_socket_client($transportHost . ':' . $port, $errno, $error, 12, STREAM_CLIENT_CONNECT);
    if (!$stream) throw new RuntimeException('SMTP connection failed: ' . $error . ' (' . $errno . ')');
    stream_set_timeout($stream, 12);
    try {
        petrova_smtp_command($stream, '', ['220']);
        $helloHost = preg_replace('/[^a-z0-9.-]/i', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
        $ehlo = petrova_smtp_command($stream, 'EHLO ' . $helloHost, ['250']);
        if ($port !== 465 && stripos($ehlo, 'STARTTLS') !== false) {
            petrova_smtp_command($stream, 'STARTTLS', ['220']);
            if (!stream_socket_enable_crypto($stream, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('SMTP TLS handshake failed.');
            }
            petrova_smtp_command($stream, 'EHLO ' . $helloHost, ['250']);
        }
        $username = trim((string)($settings['smtp_username'] ?? ''));
        $password = (string)($settings['smtp_password'] ?? '');
        if ($username !== '') {
            petrova_smtp_command($stream, 'AUTH LOGIN', ['334']);
            petrova_smtp_command($stream, base64_encode($username), ['334']);
            petrova_smtp_command($stream, base64_encode($password), ['235']);
        }
        petrova_smtp_command($stream, 'MAIL FROM:<' . $from . '>', ['250']);
        petrova_smtp_command($stream, 'RCPT TO:<' . $to . '>', ['250', '251']);
        petrova_smtp_command($stream, 'DATA', ['354']);
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $cleanBody = preg_replace("/\r?\n/", "\r\n", $body);
        $cleanBody = preg_replace('/^\./m', '..', (string)$cleanBody);
        $headers = [
            'From: Petrova <' . $from . '>',
            'To: <' . $to . '>',
            'Subject: ' . $encodedSubject,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];
        fwrite($stream, implode("\r\n", $headers) . "\r\n\r\n" . $cleanBody . "\r\n.\r\n");
        $dataResponse = petrova_smtp_read($stream);
        if (substr($dataResponse, 0, 3) !== '250') throw new RuntimeException('SMTP data rejected: ' . trim($dataResponse));
        petrova_smtp_command($stream, 'QUIT', ['221']);
        fclose($stream);
        return true;
    } catch (Throwable $error) {
        fclose($stream);
        throw $error;
    }
}

function petrova_send_mail(string $to, string $subject, string $body): bool
{
    $settings = petrova_get_settings();
    $from = trim((string)($settings['smtp_from_email'] ?: $settings['contact_email'] ?: 'no-reply@petrova.local'));
    if (!petrova_mail_address_valid($to) || !petrova_mail_address_valid($from)) return false;
    if (trim((string)($settings['smtp_host'] ?? '')) !== '') {
        try {
            return petrova_smtp_send($to, $subject, $body, $settings);
        } catch (Throwable $error) {
            petrova_mail_log($error->getMessage());
            return false;
        }
    }
    $headers = "Content-Type: text/plain; charset=UTF-8\r\nFrom: Petrova <{$from}>";
    $sent = @mail($to, $subject, $body, $headers);
    if (!$sent) petrova_mail_log('PHP mail() failed for ' . $to);
    return $sent;
}
