<?php

namespace App\Support;

use Illuminate\Support\Str;

class SubmissionToken
{
    public static function generate(?string $sessionId = null): string
    {
        $sessionId ??= self::resolveSessionId();
        $id = (string) Str::uuid();
        $signature = self::sign($id, $sessionId);

        return $id . '.' . $signature;
    }

    public static function verify(?string $token, ?string $sessionId = null): ?string
    {
        if (!is_string($token) || !str_contains($token, '.')) {
            return null;
        }

        [$id, $signature] = explode('.', $token, 2);

        if (!Str::isUuid($id) || $signature === '') {
            return null;
        }

        $sessionId ??= self::resolveSessionId();
        $expected = self::sign($id, $sessionId);

        return hash_equals($expected, $signature) ? $id : null;
    }

    public static function field(): string
    {
        $token = e(self::generate());

        return '<input type="hidden" name="_submission_token" value="' . $token . '">';
    }

    private static function sign(string $id, string $sessionId): string
    {
        return hash_hmac('sha256', $id . '|' . $sessionId, (string) config('app.key'));
    }

    private static function resolveSessionId(): string
    {
        return session()->isStarted() ? session()->getId() : '';
    }
}
