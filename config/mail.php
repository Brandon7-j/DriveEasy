<?php
/**
 * SMTP configuration for DriveEasy Email OTP delivery.
 * Update SMTP_USER and SMTP_PASS (e.g. a 16-character Gmail App Password)
 * before sending live emails.
 */
if (!defined('SMTP_HOST')) define('SMTP_HOST', 'smtp.gmail.com');
if (!defined('SMTP_PORT')) define('SMTP_PORT', 587); // 587 for STARTTLS, 465 for SSL/SMTPS
if (!defined('SMTP_USER')) define('SMTP_USER', 'your-email@gmail.com');
if (!defined('SMTP_PASS')) define('SMTP_PASS', 'your-16-char-app-password');
if (!defined('SMTP_FROM_EMAIL')) define('SMTP_FROM_EMAIL', 'your-email@gmail.com');
if (!defined('SMTP_FROM_NAME')) define('SMTP_FROM_NAME', 'DriveEasy Car Rental');

if (!function_exists('driveeasy_send_smtp_email')) {
    function driveeasy_send_smtp_email(string $toEmail, string $subject, string $body, ?string &$errDetail = null): bool {
        $host = (string)SMTP_HOST;
        $port = (int)SMTP_PORT;
        $user = trim((string)SMTP_USER);
        $pass = trim((string)SMTP_PASS);
        $from = trim((string)SMTP_FROM_EMAIL);

        if ($user === '' || $pass === '' || str_starts_with($user, 'your-')) {
            $errDetail = 'SMTP credentials not configured yet in config/mail.php.';
            return false;
        }

        $transportHost = ($port === 465) ? "ssl://$host" : $host;
        $ctx = stream_context_create([
            'ssl' => [
                'verify_peer'       => true,
                'verify_peer_name'  => true,
                'allow_self_signed' => false,
            ]
        ]);

        $fp = @stream_socket_client("$transportHost:$port", $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            $errDetail = "Socket connect failed ($errno): $errstr";
            return false;
        }

        stream_set_timeout($fp, 15);

        $readResp = function () use ($fp): string {
            $data = '';
            while ($line = fgets($fp, 515)) {
                $data .= $line;
                if (strlen($line) >= 4 && $line[3] === ' ') {
                    break;
                }
            }
            return $data;
        };

        $sendCmd = function (string $cmd, array $expectedCodes) use ($fp, $readResp, &$errDetail): bool {
            fwrite($fp, $cmd . "\r\n");
            $resp = $readResp();
            $code = substr(trim($resp), 0, 3);
            if (!in_array($code, $expectedCodes, true)) {
                $errDetail = "SMTP command '$cmd' failed: " . trim($resp);
                return false;
            }
            return true;
        };

        $greeting = $readResp();
        if (substr(trim($greeting), 0, 3) !== '220') {
            $errDetail = "Bad SMTP greeting: " . trim($greeting);
            fclose($fp);
            return false;
        }

        $ehloHost = 'localhost';
        if (!$sendCmd("EHLO $ehloHost", ['250'])) {
            fclose($fp);
            return false;
        }

        if ($port === 587) {
            if (!$sendCmd("STARTTLS", ['220'])) {
                fclose($fp);
                return false;
            }
            $cryptoOk = @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT);
            if (!$cryptoOk) {
                $errDetail = "Failed to enable TLS encryption on connection.";
                fclose($fp);
                return false;
            }
            if (!$sendCmd("EHLO $ehloHost", ['250'])) {
                fclose($fp);
                return false;
            }
        }

        if (!$sendCmd("AUTH LOGIN", ['334']) ||
            !$sendCmd(base64_encode($user), ['334']) ||
            !$sendCmd(base64_encode($pass), ['235'])) {
            fclose($fp);
            return false;
        }

        if (!$sendCmd("MAIL FROM:<$from>", ['250']) ||
            !$sendCmd("RCPT TO:<$toEmail>", ['250', '251']) ||
            !$sendCmd("DATA", ['354'])) {
            fclose($fp);
            return false;
        }

        $cleanBody = str_replace(["\r\n.", "\n."], ["\r\n..", "\n.."], $body);
        $cleanBody = preg_replace("/(?<!\r)\n/", "\r\n", $cleanBody);

        $headers = [
            "From: " . SMTP_FROM_NAME . " <$from>",
            "To: <$toEmail>",
            "Subject: $subject",
            "MIME-Version: 1.0",
            "Content-Type: text/plain; charset=UTF-8",
        ];
        $payload = implode("\r\n", $headers) . "\r\n\r\n" . $cleanBody . "\r\n.";

        if (!$sendCmd($payload, ['250'])) {
            fclose($fp);
            return false;
        }

        $sendCmd("QUIT", ['221']);
        fclose($fp);
        return true;
    }
}