<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Server-side double-submit guard for creation endpoints.
 *
 * The caller sends `Idempotency-Key: <uuid>` — one key per form
 * submission, reused only when retrying that same submission. A
 * repeat with the same key replays the first successful response
 * instead of creating a second record; the claim lives 24 hours.
 * Reusing the key with a different payload is a 409, and a second
 * submit that arrives while the first is still running is a 409
 * telling the client to retry shortly.
 *
 * Identical payloads are deliberately NOT deduplicated without a
 * key: a second identical shipment/trip can be a legitimate repeat,
 * and only the client knows whether a submit is a retry of the
 * same form or a new one. Without the header the middleware is a
 * no-op, so existing clients keep their exact current behaviour.
 * Only 2xx JSON responses are stored; a validation or server error
 * releases the claim so the client can fix the payload and retry.
 */
class EnsureIdempotency
{
    private const CLIENT_KEY_TTL_HOURS = 24;

    private const PROCESSING_STALE_SECONDS = 120;

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('POST')) {
            return $next($request);
        }

        $clientKey = trim((string) $request->header('Idempotency-Key', ''));

        if ($clientKey === '') {
            return $next($request);
        }

        if (! preg_match('/\A[!-~]{8,200}\z/', $clientKey)) {
            return response()->json([
                'message' => 'Idempotency-Key must be 8-200 printable ASCII characters without spaces.',
            ], 422);
        }

        $actorKey = $request->user() !== null
            ? 'user:'.$request->user()->id
            : 'guest:'.hash('sha256', (string) $request->ip());
        $scope = 'POST '.$request->path();
        $requestHash = $this->requestHash($request);
        $key = $clientKey;
        $ttlSeconds = self::CLIENT_KEY_TTL_HOURS * 3600;

        $claimId = $this->claim($actorKey, $scope, $key, $requestHash, $ttlSeconds);

        if ($claimId instanceof JsonResponse) {
            return $claimId;
        }

        try {
            $response = $next($request);
        } catch (Throwable $e) {
            $this->release($claimId);

            throw $e;
        }

        if ($response->isSuccessful() && $response instanceof JsonResponse) {
            DB::table('idempotency_keys')->where('id', $claimId)->update([
                'response_status' => $response->getStatusCode(),
                'response_body' => $response->getContent(),
                'updated_at' => now(),
            ]);
        } else {
            $this->release($claimId);
        }

        return $response;
    }

    /**
     * Insert the claim row, or return the response to send instead
     * (replay / conflict) when the claim already exists.
     */
    private function claim(string $actorKey, string $scope, string $key, string $requestHash, int $ttlSeconds): int|JsonResponse
    {
        try {
            return (int) DB::table('idempotency_keys')->insertGetId([
                'actor_key' => $actorKey,
                'scope' => $scope,
                'idempotency_key' => $key,
                'request_hash' => $requestHash,
                'expires_at' => now()->addSeconds($ttlSeconds),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // Fall through to inspecting the existing claim.
        }

        $existing = DB::table('idempotency_keys')
            ->where('actor_key', $actorKey)
            ->where('scope', $scope)
            ->where('idempotency_key', $key)
            ->first();

        if ($existing === null) {
            // The competing claim was released between insert and
            // lookup; ask the client to retry rather than guessing.
            return $this->conflict('A duplicate request is being processed. Please retry shortly.');
        }

        $expired = now()->greaterThan($existing->expires_at);
        $staleProcessing = $existing->response_status === null
            && now()->diffInSeconds($existing->created_at, absolute: true) > self::PROCESSING_STALE_SECONDS;

        if ($expired || $staleProcessing) {
            DB::table('idempotency_keys')->where('id', $existing->id)->delete();

            return $this->claim($actorKey, $scope, $key, $requestHash, $ttlSeconds);
        }

        if (! hash_equals((string) $existing->request_hash, $requestHash)) {
            return $this->conflict('Idempotency-Key was already used with a different payload.');
        }

        if ($existing->response_status === null) {
            return $this->conflict('A duplicate request is being processed. Please retry shortly.');
        }

        return response()->json(
            json_decode((string) $existing->response_body, true),
            (int) $existing->response_status,
        )->header('Idempotency-Replayed', 'true');
    }

    private function conflict(string $message): JsonResponse
    {
        return response()->json(['message' => $message], 409);
    }

    private function release(int $claimId): void
    {
        DB::table('idempotency_keys')->where('id', $claimId)->delete();
    }

    /**
     * HMAC of the canonical payload (sorted keys, files by content
     * hash), keyed with the app key so stored hashes of payloads
     * containing passwords cannot be brute-forced offline.
     */
    private function requestHash(Request $request): string
    {
        $payload = $this->canonicalize($request->all());

        return hash_hmac('sha256', (string) json_encode($payload), (string) config('app.key'));
    }

    private function canonicalize(mixed $value): mixed
    {
        if ($value instanceof UploadedFile) {
            return ['__file_sha256' => hash_file('sha256', $value->getRealPath())];
        }

        if (! is_array($value)) {
            return $value;
        }

        $canonical = [];
        foreach ($value as $key => $item) {
            $canonical[$key] = $this->canonicalize($item);
        }
        ksort($canonical);

        return $canonical;
    }
}
