<?php

namespace App\Support;

class EmailAddress
{
    public static function normalize(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public static function lookupHash(string $email): string
    {
        // Keep APP_KEY stable; rotating it requires rebuilding these lookup hashes.
        return hash_hmac('sha256', self::normalize($email), (string) config('app.key'));
    }
}
