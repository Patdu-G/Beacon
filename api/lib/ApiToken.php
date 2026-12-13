<?php
class ApiToken
{
    private const DAYS = 30;

    public static function issue(int $userId): string
    {
        $expires = time() + self::DAYS * 86400;
        return 'u' . $userId . 'e' . $expires . 's' . self::sign($userId, $expires);
    }

    public static function userId(?string $token): ?int
    {
        if (!$token || !preg_match('/^u(\d+)e(\d+)s([a-f0-9]{64})$/', $token, $m)) return null;
        [, $userId, $expires, $sig] = $m;
        if ((int) $expires < time()) return null;
        return hash_equals(self::sign((int) $userId, (int) $expires), $sig) ? (int) $userId : null;
    }

    public static function fromRequest(): ?string
    {
        $headers = function_exists('getallheaders') ? array_change_key_case(getallheaders(), CASE_LOWER) : [];
        $auth = $headers['authorization'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        return preg_match('/^Bearer\s+([A-Za-z0-9]{20,})$/', trim($auth), $m) ? $m[1] : null;
    }

    private static function sign(int $userId, int $expires): string
    {
        return hash_hmac('sha256', $userId . '|' . $expires, self::secret());
    }

    private static function secret(): string
    {
        static $secret = null;
        if ($secret !== null) return $secret;
        $file = __DIR__ . '/../../includes/api-secret.php';
        if (!is_file($file)) {
            file_put_contents($file, "<?php\n// Signs the mobile app's sign-in tokens. Keep it private; changing it signs everyone out.\nreturn '" . bin2hex(random_bytes(32)) . "';\n");
        }
        return $secret = (string) require $file;
    }
}
