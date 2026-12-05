<?php
/**
 * OtpMailer - Real Email (HTTPS APIs & Native SMTP TLS) & SMS OTP Delivery
 * Supports Brevo, Resend, Webhook, SMTP (Gmail 465 SSL / 587 STARTTLS), and HTTP SMS Gateways.
 */

class OtpMailer {

    public static function isEmailConfigured(): bool {
        if (User::$mailSender !== null && is_callable(User::$mailSender)) {
            return true;
        }
        return (defined('BREVO_API_KEY') && BREVO_API_KEY !== '')
            || (defined('RESEND_API_KEY') && RESEND_API_KEY !== '')
            || (defined('MAIL_WEBHOOK_URL') && MAIL_WEBHOOK_URL !== '')
            || (defined('SMTP_HOST') && SMTP_HOST !== '' && defined('SMTP_USER') && SMTP_USER !== '' && defined('SMTP_PASS') && SMTP_PASS !== '');
    }

    public static function isSmsConfigured(): bool {
        return defined('SMS_API_URL') && SMS_API_URL !== '' && defined('SMS_API_KEY') && SMS_API_KEY !== '';
    }

    /**
     * Send 6-digit password reset verification code via configured email transport.
     */
    public static function sendOtpEmail(string $toEmail, string $toName, string $code): bool {
        $fromEmail = (defined('MAIL_FROM_ADDRESS') && filter_var(MAIL_FROM_ADDRESS, FILTER_VALIDATE_EMAIL))
            ? MAIL_FROM_ADDRESS
            : ((defined('SMTP_USER') && filter_var(SMTP_USER, FILTER_VALIDATE_EMAIL)) ? SMTP_USER : 'no-reply@shopease.app');

        $subject = 'ShopEase Verification Code: ' . $code;
        $textBody = "Hello " . ($toName ?: 'User') . ",\n\n"
            . "Your 6-digit verification code for ShopEase is: " . $code . "\n\n"
            . "This code will expire in 15 minutes.\n"
            . "If you did not request a password reset, please ignore this email.";

        if (User::$mailSender !== null && is_callable(User::$mailSender)) {
            $headers = 'From: ' . $fromEmail . "\r\n" . 'Reply-To: ' . $fromEmail . "\r\n";
            try {
                return (bool)call_user_func(User::$mailSender, $toEmail, $subject, $textBody, $headers);
            } catch (Throwable $e) {
                error_log('OtpMailer callback failed: ' . $e->getMessage());
                return false;
            }
        }

        if (defined('BREVO_API_KEY') && BREVO_API_KEY !== '') {
            $payload = [
                'sender'      => ['name' => APP_NAME, 'email' => $fromEmail],
                'to'          => [['email' => $toEmail, 'name' => $toName ?: $toEmail]],
                'subject'     => $subject,
                'textContent' => $textBody,
                'htmlContent' => self::buildOtpHtml($toName, $code),
            ];
            [$codeHttp] = self::postJson('https://api.brevo.com/v3/smtp/email', $payload, ['api-key: ' . BREVO_API_KEY]);
            if ($codeHttp >= 200 && $codeHttp < 300) {
                return true;
            }
            error_log('OtpMailer Brevo HTTP status: ' . $codeHttp);
        }

        if (defined('RESEND_API_KEY') && RESEND_API_KEY !== '') {
            $payload = [
                'from'    => APP_NAME . ' <' . $fromEmail . '>',
                'to'      => [$toEmail],
                'subject' => $subject,
                'text'    => $textBody,
                'html'    => self::buildOtpHtml($toName, $code),
            ];
            [$codeHttp] = self::postJson('https://api.resend.com/emails', $payload, ['Authorization: Bearer ' . RESEND_API_KEY]);
            if ($codeHttp >= 200 && $codeHttp < 300) {
                return true;
            }
            error_log('OtpMailer Resend HTTP status: ' . $codeHttp);
        }

        if (defined('MAIL_WEBHOOK_URL') && MAIL_WEBHOOK_URL !== '') {
            $payload = [
                'to'      => $toEmail,
                'name'    => $toName,
                'subject' => $subject,
                'code'    => $code,
                'text'    => $textBody,
                'html'    => self::buildOtpHtml($toName, $code),
            ];
            [$codeHttp] = self::postJson(MAIL_WEBHOOK_URL, $payload);
            if ($codeHttp >= 200 && $codeHttp < 300) {
                return true;
            }
            error_log('OtpMailer webhook HTTP status: ' . $codeHttp);
        }

        if (defined('SMTP_HOST') && SMTP_HOST !== '' && defined('SMTP_USER') && SMTP_USER !== '' && defined('SMTP_PASS') && SMTP_PASS !== '') {
            return self::sendViaSmtp(SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS, $fromEmail, $toEmail, $toName, $subject, $textBody);
        }

        return false;
    }

    /**
     * Send 6-digit password reset verification code via configured SMS HTTP gateway.
     */
    public static function sendOtpSms(string $toPhone, string $code): bool {
        if (!self::isSmsConfigured()) {
            return false;
        }
        $msg = 'Your ' . APP_NAME . ' verification code is ' . $code . '. Valid for 15 minutes.';
        $params = [
            'api_key' => SMS_API_KEY,
            'number'  => $toPhone,
            'to'      => $toPhone,
            'message' => $msg,
        ];
        if (defined('SMS_SENDER_ID') && SMS_SENDER_ID !== '') {
            $params['senderid'] = SMS_SENDER_ID;
        }

        if (function_exists('curl_init')) {
            $ch = curl_init(SMS_API_URL);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
            curl_setopt($ch, CURLOPT_TIMEOUT, 12);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . SMS_API_KEY]);
            curl_exec($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return $httpCode >= 200 && $httpCode < 300;
        }

        return false;
    }

    private static function buildOtpHtml(string $name, string $code): string {
        $safeName = htmlspecialchars($name ?: 'User', ENT_QUOTES, 'UTF-8');
        $safeCode = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
        return "<div style='font-family:Inter,Arial,sans-serif;max-width:480px;margin:0 auto;padding:24px;border:1px solid #E5D5C3;border-radius:12px;background:#FFFDF9;color:#2A1D17;'>"
            . "<h2 style='margin:0 0 12px;color:#2A1D17;'>ShopEase Password Reset</h2>"
            . "<p style='margin:0 0 16px;color:#4A3228;'>Hello {$safeName}, use this 6-digit verification code to reset your password:</p>"
            . "<div style='font-size:28px;font-weight:700;letter-spacing:6px;padding:14px 20px;background:#F5EBE0;border-radius:8px;text-align:center;color:#2A1D17;margin-bottom:16px;'>{$safeCode}</div>"
            . "<p style='margin:0;font-size:13px;color:#7C6657;'>This code expires in 15 minutes. If you did not request this, ignore this email.</p>"
            . "</div>";
    }

    private static function postJson(string $url, array $payload, array $extraHeaders = []): array {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $headers = array_merge(['Content-Type: application/json', 'Accept: application/json'], $extraHeaders);

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
            curl_setopt($ch, CURLOPT_TIMEOUT, 12);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            $raw = (string)curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return [$code, $raw];
        }

        $ctx = stream_context_create([
            'http' => [
                'method'          => 'POST',
                'header'          => implode("\r\n", $headers),
                'content'         => $json,
                'timeout'         => 12,
                'follow_location' => 1,
                'max_redirects'   => 5,
                'ignore_errors'   => true,
            ]
        ]);
        $raw = @file_get_contents($url, false, $ctx);
        $statusLine = $http_response_header[0] ?? '';
        preg_match('/HTTP\/\S+\s+(\d{3})/', $statusLine, $m);
        return [isset($m[1]) ? (int)$m[1] : 0, (string)$raw];
    }

    private static function smtpRead($socket): array {
        $resp = '';
        $code = 0;
        while (($line = fgets($socket, 515)) !== false) {
            $resp .= $line;
            $code = (int)substr($line, 0, 3);
            if (strlen($line) < 4 || substr($line, 3, 1) === ' ') {
                break;
            }
        }
        return [$code, $resp];
    }

    private static function smtpCmd($socket, string $cmd, array $expectedCodes): bool {
        fwrite($socket, $cmd . "\r\n");
        [$code, $resp] = self::smtpRead($socket);
        if (!in_array($code, $expectedCodes, true)) {
            error_log('OtpMailer SMTP unexpected response (' . $code . '): ' . trim($resp));
            return false;
        }
        return true;
    }

    private static function sendViaSmtp(
        string $host,
        int $port,
        string $user,
        string $pass,
        string $fromEmail,
        string $toEmail,
        string $toName,
        string $subject,
        string $textBody
    ): bool {
        $remote = ($port === 465 ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $sock = @stream_socket_client($remote, $errno, $errstr, 12, STREAM_CLIENT_CONNECT, $ctx);
        if (!$sock) {
            error_log("OtpMailer SMTP connect failed ({$errno}): {$errstr}");
            return false;
        }
        stream_set_timeout($sock, 12);

        try {
            [$greet] = self::smtpRead($sock);
            if ($greet !== 220) {
                return false;
            }
            $ehloHost = preg_replace('/[^a-zA-Z0-9\.\-]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
            if (!self::smtpCmd($sock, 'EHLO ' . $ehloHost, [250])) {
                return false;
            }

            if ($port !== 465) {
                if (!self::smtpCmd($sock, 'STARTTLS', [220])) {
                    return false;
                }
                if (!@stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    error_log('OtpMailer SMTP STARTTLS negotiation failed.');
                    return false;
                }
                if (!self::smtpCmd($sock, 'EHLO ' . $ehloHost, [250])) {
                    return false;
                }
            }

            if (!self::smtpCmd($sock, 'AUTH LOGIN', [334])
                || !self::smtpCmd($sock, base64_encode($user), [334])
                || !self::smtpCmd($sock, base64_encode($pass), [235])) {
                return false;
            }

            if (!self::smtpCmd($sock, 'MAIL FROM:<' . $fromEmail . '>', [250])
                || !self::smtpCmd($sock, 'RCPT TO:<' . $toEmail . '>', [250, 251])
                || !self::smtpCmd($sock, 'DATA', [354])) {
                return false;
            }

            $safeName = str_replace(["\r", "\n"], '', $toName ?: $toEmail);
            $safeSubj = str_replace(["\r", "\n"], '', $subject);
            $msg  = 'From: ' . APP_NAME . ' <' . $fromEmail . ">\r\n";
            $msg .= 'To: ' . $safeName . ' <' . $toEmail . ">\r\n";
            $msg .= 'Subject: ' . $safeSubj . "\r\n";
            $msg .= "MIME-Version: 1.0\r\n";
            $msg .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
            $normalizedBody = str_replace(["\r\n", "\r"], "\n", $textBody);
            $normalizedBody = preg_replace('/^\./m', '..', $normalizedBody);
            $msg .= str_replace("\n", "\r\n", $normalizedBody) . "\r\n.";

            if (!self::smtpCmd($sock, $msg, [250])) {
                return false;
            }
            @fwrite($sock, "QUIT\r\n");
            return true;
        } finally {
            @fclose($sock);
        }
    }
}
