<?php

class Csrf
{
    public static function token(): string
    {
        return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    }

    public static function verify(mixed $receivedToken): bool
    {
        $sessionToken = $_SESSION['csrf_token'] ?? null;

        return is_string($receivedToken)
            && is_string($sessionToken)
            && hash_equals($sessionToken, $receivedToken);
    }
}
