<?php
class Api
{
    private static ?array $input = null;

    public static function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function fail(int $status, string $message, array $fields = []): never
    {
        self::json(['error' => $message] + ($fields ? ['fields' => $fields] : []), $status);
    }

    public static function allow(string ...$methods): string
    {
        $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($m, $methods, true)) self::fail(405, 'Method not allowed.');
        return $m;
    }

    public static function input(): array
    {
        if (self::$input === null) {
            $type = $_SERVER['CONTENT_TYPE'] ?? '';
            self::$input = str_contains($type, 'application/json')
                ? (json_decode(file_get_contents('php://input'), true) ?: [])
                : $_POST;
        }
        return self::$input;
    }

    public static function baseUrl(): string
    {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $root  = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME']))), '/');
        return ($https ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $root;
    }

    public static function iso(?string $datetime): ?string
    {
        return $datetime ? date('c', strtotime($datetime)) : null;
    }

    public static function reportId(string $code): int
    {
        return preg_match('/^#?(?:BCN-?)?0*(\d{1,9})$/i', trim($code), $m) ? (int) $m[1] : 0;
    }
}
