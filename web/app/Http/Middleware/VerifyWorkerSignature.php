<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Accepts a request only if it carries a fresh, never-seen, correctly signed
 * HMAC (contracts/signing.md). Fails closed when no secret is configured.
 */
class VerifyWorkerSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('worker.secret');
        $timestamp = (string) $request->header('X-Worker-Timestamp', '');
        $nonce = (string) $request->header('X-Worker-Nonce', '');
        $signature = (string) $request->header('X-Worker-Signature', '');

        if (strlen($secret) < 32
            || ! ctype_digit($timestamp)
            || abs(time() - (int) $timestamp) > config('worker.max_clock_skew')
            || ! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $nonce)
            || ! hash_equals(self::sign($secret, $timestamp, $nonce, $request), $signature)) {
            return self::deny();
        }

        // Only signed requests reach the nonce table, so strangers cannot fill it.
        try {
            DB::table('worker_nonces')->insert(['nonce' => $nonce, 'created_at' => now()]);
        } catch (QueryException) {
            return self::deny(); // nonce already used: replay
        }
        if (random_int(1, 50) === 1) {
            DB::table('worker_nonces')->where('created_at', '<', now()->subMinutes(15))->delete();
        }

        return $next($request);
    }

    public static function sign(string $secret, string $timestamp, string $nonce, Request $request): string
    {
        $canonical = implode("\n", [
            $timestamp,
            $nonce,
            strtoupper($request->getMethod()),
            '/'.ltrim($request->getPathInfo(), '/'),
            hash('sha256', $request->getContent()),
        ]);

        return hash_hmac('sha256', $canonical, $secret);
    }

    private static function deny(): Response
    {
        return response()->json(['error' => 'unauthorized'], 401);
    }
}
