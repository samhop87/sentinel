<?php

namespace App\Services;

use Illuminate\Support\Str;

class FingerprintService
{
    public function make(array $payload): string
    {
        $class = strtolower((string) ($payload['exception_class'] ?? 'error'));
        $message = $this->normalizeMessage((string) ($payload['message'] ?? 'unknown exception'));
        $culprit = strtolower((string) ($this->culprit($payload['stacktrace'] ?? []) ?? 'unknown'));

        return hash('sha256', implode('|', [$class, $message, $culprit]));
    }

    public function culprit(array $frames): ?string
    {
        foreach ($frames as $frame) {
            if (! is_array($frame)) {
                continue;
            }

            $file = (string) ($frame['file'] ?? '');

            if ($file !== '' && ! str_contains($file, '/vendor/')) {
                $function = trim(implode('::', array_filter([
                    $frame['class'] ?? null,
                    $frame['function'] ?? null,
                ])), ':');

                return trim(implode(':', array_filter([
                    basename($file),
                    $function !== '' ? $function : null,
                ])), ':');
            }
        }

        return null;
    }

    protected function normalizeMessage(string $message): string
    {
        $message = Str::lower(trim(preg_replace('/\s+/', ' ', $message)));
        $message = preg_replace('/[0-9a-f]{8}-[0-9a-f-]{27}/i', ':uuid', $message);
        $message = preg_replace('/\b\d{4,}\b/', ':n', $message);

        return $message ?: 'unknown exception';
    }
}
