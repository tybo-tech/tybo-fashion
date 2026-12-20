<?php
require_once __DIR__ . '/../config/env.php';

/** Sends transactional mail through the existing Tybo mail service. */
class Mailer
{
    public static function send($toEmail, $toName, $subject, $html)
    {
        $url = Env::get('MAIL_SERVICE_URL', '');
        if ($url === '') {
            error_log('Mailer: MAIL_SERVICE_URL is not configured.');
            return false;
        }

        $payload = json_encode(array(
            'sender_name' => Env::get('MAIL_FROM_NAME', 'Tybo Fashion'),
            'recipient_name' => (string) $toName,
            'recipient_email' => (string) $toEmail,
            'subject' => (string) $subject,
            'message' => (string) $html,
        ));

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => array('Content-Type: application/json'),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 15,
            ));
            $result = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($result === false || $code >= 400) {
                error_log('Mailer: send failed (HTTP ' . $code . ').');
                return false;
            }
            return true;
        }

        $context = stream_context_create(array('http' => array(
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\n",
            'content' => $payload,
            'timeout' => 15,
        )));
        $result = @file_get_contents($url, false, $context);
        if ($result === false) {
            error_log('Mailer: send failed.');
            return false;
        }
        return true;
    }
}