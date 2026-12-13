<?php
class ApiAuth
{
    private static ?array $user = null;

    public static function user(string ...$roles): array
    {
        if (self::$user === null) {
            $token = ApiToken::fromRequest();
            if (!$token) Api::fail(401, 'Please log in.');
            $id = ApiToken::userId($token);
            $row = $id ? db_row('get_user', ['p_user_id' => $id]) : null;
            if (!$row || $row['account_status'] !== 'verified') Api::fail(401, 'Your session has ended. Please log in again.');
            db_call('record_activity', ['p_user_id' => $id]);
            self::$user = $row;
        }
        if ($roles && !in_array(self::$user['role'], $roles, true)) Api::fail(403, 'Your account can’t do this.');
        return self::$user;
    }

    public static function refresh(): array
    {
        return self::$user = db_row('get_user', ['p_user_id' => (int) self::$user['user_id']]);
    }
}
