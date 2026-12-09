<?php
declare(strict_types=1);

namespace App\Utility;

use Cake\Core\Configure;
use Cake\Mailer\TransportFactory;
use RuntimeException;

/**
 * Sends one HTML message through the configured SMTP server.
 * Cake's SMTP transport was returning an empty reply on this host.
 */
class SmtpMail
{
    public static function send(string $to, string $subject, string $html): void
    {
        $graph = (array)Configure::read('GraphMail');
        $tenant = trim((string)($graph['tenantId'] ?? ''));
        $clientId = trim((string)($graph['clientId'] ?? ''));
        $secret = (string)($graph['clientSecret'] ?? '');
        $mailbox = trim((string)($graph['mailbox'] ?? ''));
        if ($tenant !== '' && $clientId !== '' && $secret !== '' && $mailbox !== '') {
            self::sendGraph($tenant, $clientId, $secret, $mailbox, $to, $subject, $html);

            return;
        }

        $cfg = (array)TransportFactory::getConfig('default');
        $host = (string)($cfg['host'] ?? 'smtp.gmail.com');
        $port = (int)($cfg['port'] ?? 587);
        $username = (string)($cfg['username'] ?? '');
        $password = (string)($cfg['password'] ?? '');
        $from = $username !== '' ? $username : 'info@kodexcc.com';
        $tls = array_key_exists('tls', $cfg) ? !empty($cfg['tls']) : $port === 587;

        $errno = 0;
        $err = '';
        $fp = stream_socket_client('tcp://' . $host . ':' . $port, $errno, $err, 20);
        if (!$fp) {
            throw new RuntimeException('Could not connect to the mail server. ' . $err);
        }
        stream_set_timeout($fp, 20);
        try {
            self::expect($fp, '220', 'connect');
            self::command($fp, 'EHLO kodexcc.com', '250');
            if ($tls) {
                self::command($fp, 'STARTTLS', '220');
                $crypto = STREAM_CRYPTO_METHOD_TLS_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_1_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                    $crypto |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
                }
                if (!stream_socket_enable_crypto($fp, true, $crypto)) {
                    throw new RuntimeException('The mail server did not start a secure connection.');
                }
                self::command($fp, 'EHLO kodexcc.com', '250');
            }
            self::command($fp, 'AUTH LOGIN', '334');
            self::command($fp, base64_encode($username), '334');
            self::command($fp, base64_encode($password), '235');
            self::command($fp, 'MAIL FROM:<' . $from . '>', '250');
            self::command($fp, 'RCPT TO:<' . $to . '>', '250');
            self::command($fp, 'DATA', '354');
            $payload = self::message($from, $to, $subject, $html);
            fwrite($fp, $payload . "\r\n.\r\n");
            self::expect($fp, '250', 'sent');
            self::command($fp, 'QUIT', '221');
        } finally {
            fclose($fp);
        }
    }

    private static function sendGraph(string $tenant, string $clientId, string $secret, string $mailbox, string $to, string $subject, string $html): void
    {
        $token = self::graphToken($tenant, $clientId, $secret);
        $payload = json_encode([
            'message' => [
                'subject' => $subject,
                'body' => [
                    'contentType' => 'HTML',
                    'content' => $html,
                ],
                'toRecipients' => [
                    ['emailAddress' => ['address' => $to]],
                ],
            ],
            'saveToSentItems' => true,
        ], JSON_UNESCAPED_UNICODE);
        if ($payload === false) {
            throw new RuntimeException('The email could not be prepared.');
        }

        $url = 'https://graph.microsoft.com/v1.0/users/' . rawurlencode($mailbox) . '/sendMail';
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
        ]);
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($body === false) {
            throw new RuntimeException('Could not reach Microsoft Graph. ' . $err);
        }
        if ($status !== 202) {
            $decoded = json_decode((string)$body, true);
            $message = (string)($decoded['error']['message'] ?? '');
            if ($message === '') {
                $message = 'Microsoft Graph returned HTTP ' . $status;
            }
            throw new RuntimeException($message);
        }
    }

    private static function graphToken(string $tenant, string $clientId, string $secret): string
    {
        $ch = curl_init('https://login.microsoftonline.com/' . rawurlencode($tenant) . '/oauth2/v2.0/token');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'client_id' => $clientId,
                'client_secret' => $secret,
                'scope' => 'https://graph.microsoft.com/.default',
                'grant_type' => 'client_credentials',
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($body === false) {
            throw new RuntimeException('Could not sign in to Microsoft. ' . $err);
        }
        $decoded = json_decode((string)$body, true);
        $token = (string)($decoded['access_token'] ?? '');
        if ($token === '') {
            $message = (string)($decoded['error_description'] ?? $decoded['error'] ?? 'Microsoft did not return an access token.');
            throw new RuntimeException($message);
        }

        return $token;
    }

    private static function message(string $from, string $to, string $subject, string $html): string
    {
        $encoded = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $body = preg_replace('/^\./m', '..', str_replace(["\r\n", "\r"], "\n", $html));
        $body = str_replace("\n", "\r\n", (string)$body);
        $headers = [
            'Date: ' . date(DATE_RFC2822),
            'From: KodexCC <' . $from . '>',
            'To: <' . $to . '>',
            'Subject: ' . $encoded,
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];

        return implode("\r\n", $headers) . "\r\n\r\n" . $body;
    }

    private static function command($fp, string $command, string $code): void
    {
        fwrite($fp, $command . "\r\n");
        $label = str_starts_with($command, 'AUTH') || preg_match('/^[A-Za-z0-9+\/=]{8,}$/', $command) ? 'auth' : strtok($command, ' ');
        self::expect($fp, $code, (string)$label);
    }

    private static function expect($fp, string $code, string $step): void
    {
        $data = '';
        $started = time();
        while (time() - $started < 20) {
            $chunk = fread($fp, 2048);
            if ($chunk === false) {
                break;
            }
            if ($chunk === '') {
                $meta = stream_get_meta_data($fp);
                if (!empty($meta['timed_out']) || !empty($meta['eof'])) {
                    break;
                }
                usleep(100000);
                continue;
            }
            $data .= $chunk;
            $lines = preg_split("/\r\n|\n/", rtrim($data, "\r\n"));
            $last = (string)end($lines);
            if (preg_match('/^(\d{3}) /', $last, $m)) {
                if ($m[1] !== $code) {
                    $reply = trim(str_replace(["\r", "\n"], ' ', $data));
                    if (str_contains($reply, 'Username and Password not accepted') || str_contains($reply, 'BadCredentials')) {
                        throw new RuntimeException('Gmail rejected this mailbox password. In the Google account, create an App Password and paste that 16-character password into config/app_local.php, then send again.');
                    }
                    throw new RuntimeException($step . ': ' . $reply);
                }

                return;
            }
        }
        throw new RuntimeException($step . ': ' . ($data !== '' ? trim(str_replace(["\r", "\n"], ' ', $data)) : 'The mail server did not answer.'));
    }
}
