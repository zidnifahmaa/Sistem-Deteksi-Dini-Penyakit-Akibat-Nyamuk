<?php

namespace App\Http\Middleware;

use App\Support\SubmissionToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class PreventDuplicateSubmission
{
    private const WRITE_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];
    private const LOCK_TTL_SECONDS = 30;
    private const COOLDOWN_SECONDS = 5;

    public function handle(Request $request, Closure $next): Response
    {
        if (!in_array($request->method(), self::WRITE_METHODS, true)) {
            return $next($request);
        }

        $hasSession = $request->hasSession();
        $sessionId = $hasSession ? $request->session()->getId() : (string) $request->ip();

        $rawToken = $request->input('_submission_token');
        if ($rawToken !== null) {
            $tokenId = SubmissionToken::verify(is_string($rawToken) ? $rawToken : null, $hasSession ? $sessionId : '');
            if ($tokenId === null) {
                return $this->duplicateResponse($request, 'Token formulir tidak valid atau sudah kedaluwarsa. Silakan muat ulang halaman.');
            }

            $tokenTtlMinutes = max((int) config('session.lifetime', 120), 10);
            $tokenKey = 'submit_token:' . sha1($sessionId . '|' . $tokenId);

            if (!Cache::add($tokenKey, true, now()->addMinutes($tokenTtlMinutes))) {
                return $this->duplicateResponse($request);
            }
        }

        $fingerprint = $this->fingerprint($request, $sessionId);
        $lockKey = 'submit_lock:' . $fingerprint;
        $recentKey = 'submit_recent:' . $fingerprint;

        if (Cache::has($recentKey) || !Cache::add($lockKey, true, self::LOCK_TTL_SECONDS)) {
            return $this->duplicateResponse($request);
        }

        try {
            $response = $next($request);
        } finally {
            Cache::forget($lockKey);
        }

        if ($this->shouldRecordCooldown($request, $response, $hasSession, $sessionId)) {
            Cache::put($recentKey, true, self::COOLDOWN_SECONDS);
        }

        return $response;
    }

    private function shouldRecordCooldown(Request $request, Response $response, bool $hasSession, string $sessionId): bool
    {
        if ($response->getStatusCode() >= 400) {
            return false;
        }

        if (!$hasSession || !$request->hasSession()) {
            return true;
        }

        $session = $request->session();

        // Session invalidated (e.g. logout) or regenerated
        if ($session->getId() !== $sessionId) {
            return false;
        }

        if ($session->has('errors') || $session->has('error') || $session->has('cooldown')) {
            return false;
        }

        return true;
    }

    private function duplicateResponse(Request $request, ?string $message = null): Response
    {
        $message ??= 'Formulir sedang diproses atau sudah dikirim sebelumnya. Mohon tidak mengirim ulang.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 409);
        }

        return redirect()
            ->back()
            ->withInput($request->except(['password', 'password_confirmation', '_token', '_submission_token']))
            ->with('error', $message);
    }

    private function fingerprint(Request $request, string $sessionId): string
    {
        $payload = $request->except(['_token', '_submission_token']);
        $normalized = $this->normalizePayload($payload);

        foreach ($request->allFiles() as $key => $file) {
            $normalized['_files'][$key] = $this->normalizeFile($file);
        }

        return sha1($sessionId . '|' . $request->method() . '|' . $request->path() . '|' . json_encode($normalized));
    }

    private function normalizePayload(mixed $value): mixed
    {
        if ($value instanceof UploadedFile) {
            return $this->normalizeFile($value);
        }

        if (!is_array($value)) {
            return $value;
        }

        ksort($value);

        foreach ($value as $k => $v) {
            $value[$k] = $this->normalizePayload($v);
        }

        return $value;
    }

    private function normalizeFile(mixed $file): mixed
    {
        if (is_array($file)) {
            return array_map(fn ($item) => $this->normalizeFile($item), $file);
        }

        if (!$file instanceof UploadedFile) {
            return null;
        }

        $realPath = $file->getRealPath();

        return [
            'name' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
            'hash' => ($realPath && is_file($realPath)) ? md5_file($realPath) : null,
        ];
    }
}
