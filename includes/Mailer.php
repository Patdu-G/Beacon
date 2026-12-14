<?php

require_once __DIR__ . '/lib/PHPMailer/Exception.php';
require_once __DIR__ . '/lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

class Mailer
{
    private static ?array $config = null;

    public static function config(): array
    {
        if (self::$config === null) {
            $file = __DIR__ . '/mail-config.php';
            self::$config = is_file($file) ? (require $file) : [];
        }
        return self::$config;
    }

    public static function configured(): bool
    {
        $c = self::config();
        return !empty($c['host']) && !empty($c['username']) && !empty($c['password']);
    }

    public static function send(string $toEmail, string $toName, string $subject, string $html, string $text): void
    {
        $c = self::config();
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = $c['host'];
        $mail->Port       = (int) ($c['port'] ?? 587);
        $mail->SMTPAuth   = true;
        $mail->Username   = $c['username'];
        $mail->Password   = $c['password'];
        $mail->SMTPSecure = ($c['encryption'] ?? 'tls') === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        if (($c['encryption'] ?? 'tls') === 'none') {
            $mail->SMTPSecure = '';
            $mail->SMTPAutoTLS = false;
        }
        $mail->Timeout    = 15;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom($c['from_email'] ?: $c['username'], $c['from_name'] ?? 'BEACON');
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = $text;
        $mail->send();
    }
}
