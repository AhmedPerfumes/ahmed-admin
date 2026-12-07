<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LogRequestsAndResponses
{
    private const MAX_BODY_LOG_BYTES = 8192;

    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'otp',
        'token',
        'access_token',
        'refresh_token',
        'cvv',
        'card_number',
        'authorization',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('OPTIONS') || $request->attributes->get('_logged_by_custom_logs')) {
            return $next($request);
        }

        $request->attributes->set('_logged_by_custom_logs', true);

        $visitorId = $this->resolveSafeId($request->header('X-Visitor-ID'), 'no-visitor');
        $requestId = $this->resolveSafeId(
            $request->header('X-Request-ID'),
            'req_' . strtolower(Str::random(8))
        );

        $request->attributes->set('visitor_id', $visitorId);
        $request->attributes->set('request_id', $requestId);

        // Share across all channels & downstream services for the entire request lifecycle
        Log::shareContext([
            'visitor_id' => $visitorId,
            'request_id' => $requestId,
        ]);

        $startTime = hrtime(true);

        Log::info('>>Incoming request<<', [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'ip' => $request->ip(),
            'origin' => $request->header('Origin') ?: $request->header('Referer'),
            'user_agent' => $request->userAgent(),
            'payload' => $this->getSanitizedPayload($request),
        ]);

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            $durationMs = round((hrtime(true) - $startTime) / 1_000_000, 1);

            Log::error('>>Outgoing response<<', [
                'url' => $request->fullUrl(),
                'status' => 500,
                'duration_ms' => $durationMs,
                'customer_id' => $this->resolveCustomerId(),
                'exception' => $e->getMessage(),
            ]);

            throw $e;
        }

        $durationMs = round((hrtime(true) - $startTime) / 1_000_000, 1);
        $status = method_exists($response, 'status')
            ? $response->status()
            : $response->getStatusCode();

        $exceptionMsg = (property_exists($response, 'exception') && $response->exception)
            ? $response->exception->getMessage()
            : null;

        $response->headers->set('X-Request-ID', $requestId);

        Log::info('>>Outgoing response<<', [
            'url' => $request->fullUrl(),
            'status' => $status,
            'duration_ms' => $durationMs,
            'customer_id' => $this->resolveCustomerId(),
            'body' => $this->getSanitizedResponseBody($response),
            'exception' => $exceptionMsg,
        ]);

        return $response;
    }

    protected function resolveSafeId(?string $value, string $fallback): string
    {
        if (is_string($value) && preg_match('/^[A-Za-z0-9_-]{4,64}$/', $value)) {
            return $value;
        }

        return $fallback;
    }

    protected function resolveCustomerId(): mixed
    {
        try {
            $user = Auth::guard('api')->user() ?? Auth::user();
            return $user?->id;
        } catch (\Throwable) {
            return null;
        }
    }

    protected function getSanitizedPayload(Request $request): array|string
    {
        $payload = $request->all();
        $sanitized = $this->redactRecursive($payload);

        $encoded = json_encode($sanitized);
        if (is_string($encoded) && strlen($encoded) > self::MAX_BODY_LOG_BYTES) {
            return [
                '_truncated' => true,
                'size_bytes' => strlen($encoded),
                'keys' => array_keys($payload),
            ];
        }

        return $sanitized;
    }

    protected function getSanitizedResponseBody(Response $response): mixed
    {
        if ($response instanceof BinaryFileResponse || $response instanceof StreamedResponse) {
            return '[Stream/Binary response]';
        }

        $content = method_exists($response, 'getContent') ? $response->getContent() : null;
        if (!is_string($content) || $content === '') {
            return null;
        }

        $byteLength = strlen($content);
        if ($byteLength > self::MAX_BODY_LOG_BYTES) {
            return "[Response body omitted: {$byteLength} bytes]";
        }

        $decoded = json_decode($content, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $this->redactRecursive($decoded);
        }

        return $content;
    }

    protected function redactRecursive(mixed $data): mixed
    {
        if ($data instanceof UploadedFile) {
            return [
                '_uploaded_file' => $data->getClientOriginalName(),
                'size_bytes' => $data->getSize(),
            ];
        }

        if (!is_array($data)) {
            return $data;
        }

        $result = [];
        foreach ($data as $key => $value) {
            $normalizedKey = strtolower((string) $key);
            if ($this->isSensitiveKey($normalizedKey)) {
                $result[$key] = '[REDACTED]';
            } else {
                $result[$key] = $this->redactRecursive($value);
            }
        }

        return $result;
    }

    protected function isSensitiveKey(string $normalizedKey): bool
    {
        if (in_array($normalizedKey, self::SENSITIVE_KEYS, true)) {
            return true;
        }

        return str_contains($normalizedKey, 'password') || str_contains($normalizedKey, 'secret');
    }
}
