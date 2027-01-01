<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

final class LoginRateLimit
{
    public function handle(Request $request, Closure $next): Response
    {
        $rawEmail = $request->input('email');
        $email = is_string($rawEmail) ? mb_strtolower(trim($rawEmail)) : '';
        $ip = (string) ($request->ip() ?: 'unknown');
        $pairKey = 'matigo-login:pair:'.hash('sha256', $email.'|'.$ip);
        $ipKey = 'matigo-login:ip:'.hash('sha256', $ip);
        $pairLimit = max(1, (int) config('matigo.login_max_attempts', 5));
        $accountLimit = max(1, (int) config('matigo.login_account_max_attempts', 10));
        $ipLimit = max(1, (int) config('matigo.login_ip_max_attempts', 30));
        $decay = max(1, (int) config('matigo.login_decay_seconds', 60));
        $accountDecay = max(1, (int) config('matigo.login_account_decay_seconds', 300));
        $ipDecay = max(1, (int) config('matigo.login_ip_decay_seconds', 60));
        $accountKey = 'matigo-login:account:'.hash('sha256', $email);

        $retryAfter = 0;
        foreach ([[$pairKey, $pairLimit], [$accountKey, $accountLimit], [$ipKey, $ipLimit]] as [$rateKey, $maxAttempts]) {
            if (RateLimiter::tooManyAttempts($rateKey, $maxAttempts)) {
                $retryAfter = max($retryAfter, RateLimiter::availableIn($rateKey));
            }
        }

        if ($retryAfter > 0) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Trop de tentatives. Réessayez ultérieurement.',
                'meta' => ['retry_after_seconds' => $retryAfter],
            ], 429, ['Retry-After' => (string) $retryAfter]);
        }

        // Toute requête consomme le quota IP, même si les champs sont mal formés.
        RateLimiter::hit($ipKey, $ipDecay);
        $response = $next($request);

        if ($response->getStatusCode() === 401) {
            RateLimiter::hit($pairKey, $decay);
            RateLimiter::hit($accountKey, $accountDecay);
        } elseif ($response->isSuccessful()) {
            RateLimiter::clear($pairKey);
            RateLimiter::clear($accountKey);
        }

        return $response;
    }
}
