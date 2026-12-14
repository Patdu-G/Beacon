<?php

require_once __DIR__ . '/Secret.php';
require_once __DIR__ . '/Mailer.php';

class PasswordReset
{
    public const MINUTES = 30;

    public static function sendLink(string $email): void
    {
        $account = db_row('get_login', ['p_email' => $email]);
        if (!$account) return;

        $user = db_row('get_user', ['p_user_id' => (int) $account['user_id']]);
        $link = self::appUrl() . '/reset-password.php?t=' . self::token((int) $account['user_id'], $account['password_hash']);
        $name = $user['first_name'] ?? 'there';
        $minutes = self::MINUTES;

        $html = '<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;color:#1f1f1f">'
              . '<h2 style="color:#c8102e;margin:0 0 12px">Reset your BEACON password</h2>'
              . '<p>Hi ' . e(ucwords(strtolower($name))) . ',</p>'
              . '<p>We got a request to reset the password for your BEACON account. Click the button below to choose a new one.</p>'
              . '<p style="margin:24px 0"><a href="' . e($link) . '" style="background:#c8102e;color:#fff;padding:12px 20px;border-radius:10px;text-decoration:none;font-weight:bold">Reset password</a></p>'
              . "<p style=\"color:#6b6b6b;font-size:13px\">This link expires in $minutes minutes and works only once. If you didn't ask for this, you can ignore this email; your password stays the same.</p>"
              . '<p style="color:#6b6b6b;font-size:13px">Barangay Wawa, Tanauan City</p></div>';
        $text = "Reset your BEACON password: $link\n\nThis link expires in $minutes minutes and works only once. If you didn't ask for this, ignore this email.";

        Mailer::send($email, (string) ($user['full_name'] ?? $email), 'Reset your BEACON password', $html, $text);
    }

    public static function userFor(string $token): ?array
    {
        if (!preg_match('/^u(\d+)e(\d+)s([a-f0-9]{64})$/', $token, $m)) return null;
        [, $userId, $expires, $sig] = $m;
        if ((int) $expires < time()) return null;

        $user = db_row('get_user', ['p_user_id' => (int) $userId]);
        $account = $user ? db_row('get_login', ['p_email' => $user['email']]) : null;
        if (!$account) return null;

        $expected = self::sign((int) $userId, (int) $expires, $account['password_hash']);
        return hash_equals($expected, $sig) ? $user : null;
    }

    public static function reset(array $user, string $password): void
    {
        db_call('change_password', [
            'p_user_id' => (int) $user['user_id'],
            'p_password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
    }

    private static function token(int $userId, string $passwordHash): string
    {
        $expires = time() + self::MINUTES * 60;
        return 'u' . $userId . 'e' . $expires . 's' . self::sign($userId, $expires, $passwordHash);
    }

    private static function sign(int $userId, int $expires, string $passwordHash): string
    {
        return hash_hmac('sha256', "reset|$userId|$expires|$passwordHash", Secret::get());
    }

    private static function appUrl(): string
    {
        $configured = rtrim((string) (Mailer::config()['app_url'] ?? ''), '/');
        if ($configured !== '') return $configured;
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $root  = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
        return ($https ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $root;
    }
}
