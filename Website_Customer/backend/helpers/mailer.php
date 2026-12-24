<?php

function smtp_read_response($socket): array
{
    $response = '';
    $code = 0;

    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (strlen($line) >= 4) {
            $code = (int) substr($line, 0, 3);
            if ($line[3] === ' ') {
                break;
            }
        }
    }

    return [(bool) $code, $code, trim($response)];
}

function smtp_expect($socket, array $codes): bool
{
    [$ok, $code, $response] = smtp_read_response($socket);
    if (!$ok || !in_array($code, $codes, true)) {
        throw new RuntimeException('Máy chủ SMTP trả về lỗi: ' . $response);
    }
    return true;
}

function smtp_send_command($socket, $command, array $successCodes): bool
{
    fwrite($socket, $command . "\r\n");
    return smtp_expect($socket, $successCodes);
}

function send_smtp_email(array $mailConfig, string $recipient, string $subject, string $body): bool
{
    $host = trim((string) ($mailConfig['host'] ?? ''));
    $username = trim((string) ($mailConfig['username'] ?? ''));
    $password = (string) ($mailConfig['password'] ?? '');
    $fromEmail = trim((string) ($mailConfig['from_email'] ?? ''));
    $fromName = trim((string) ($mailConfig['from_name'] ?? ''));
    $port = (int) ($mailConfig['port'] ?? 587);
    $encryption = strtolower((string) ($mailConfig['encryption'] ?? 'tls'));

    if ($host === '' || $username === '' || $password === '' || $fromEmail === '' || $port < 1) {
        throw new RuntimeException('SMTP chưa được cấu hình.');
    }

    $remote = $encryption === 'ssl'
        ? 'ssl://' . $host . ':' . $port
        : $host . ':' . $port;
    $socket = @fsockopen($remote, $port, $errorNumber, $errorString, 15);
    if (!$socket) {
        throw new RuntimeException('Không thể kết nối máy chủ SMTP: ' . $errorString);
    }

    stream_set_timeout($socket, 15);
    smtp_expect($socket, [220]);
    smtp_send_command($socket, 'EHLO localhost', [250]);

    if ($encryption === 'tls') {
        smtp_send_command($socket, 'STARTTLS', [220]);
        stream_context_set_option($socket, 'ssl', 'SNI_enabled', true);
        stream_context_set_option($socket, 'ssl', 'peer_name', $host);
        stream_context_set_option($socket, 'ssl', 'verify_peer', false);
        stream_context_set_option($socket, 'ssl', 'verify_peer_name', false);
        if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            throw new RuntimeException('Không thể bật mã hóa TLS với máy chủ SMTP.');
        }
        smtp_send_command($socket, 'EHLO localhost', [250]);
    }

    smtp_send_command($socket, 'AUTH LOGIN', [334]);
    smtp_send_command($socket, base64_encode($username), [334]);
    smtp_send_command($socket, base64_encode($password), [235]);
    smtp_send_command($socket, 'MAIL FROM:<' . $fromEmail . '>', [250]);
    smtp_send_command($socket, 'RCPT TO:<' . $recipient . '>', [250, 251]);
    smtp_send_command($socket, 'DATA', [354]);

    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $headers = [
        'From: ' . ($fromName !== '' ? '=?UTF-8?B?' . base64_encode($fromName) . '?= <' . $fromEmail . '>' : $fromEmail),
        'To: <' . $recipient . '>',
        'Subject: ' . $encodedSubject,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];
    $normalizedBody = str_replace(["\r\n", "\r"], "\n", $body);
    $normalizedBody = str_replace("\n", "\r\n", $normalizedBody);
    fwrite($socket, implode("\r\n", $headers) . "\r\n\r\n" . $normalizedBody . "\r\n.\r\n");
    smtp_expect($socket, [250]);
    smtp_send_command($socket, 'QUIT', [221]);
    fclose($socket);

    return true;
}
