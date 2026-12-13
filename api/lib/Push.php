<?php
class Push
{
    public static function enabled(): bool
    {
        return false;
    }

    public static function send(array $userIds, string $title, string $body, array $data = [], bool $urgent = false): void
    {
    }
}
