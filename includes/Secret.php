<?php

class Secret
{
    private static ?string $value = null;

    public static function get(): string
    {
        if (self::$value !== null) return self::$value;
        $file = __DIR__ . '/api-secret.php';
        if (!is_file($file)) {
            file_put_contents($file, "<?php\nreturn '" . bin2hex(random_bytes(32)) . "';\n");
        }
        return self::$value = (string) require $file;
    }
}
