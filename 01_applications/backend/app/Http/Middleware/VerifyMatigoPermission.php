<?php
namespace App\Http\Middleware;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use Closure; use Illuminate\Http\Request; use Symfony\Component\HttpFoundation\Response;
class VerifyMatigoPermission { public function handle(Request $request, Closure $next, string $permission): Response { abort_unless($request->user() && app(PermissionChecker::class)->allows((int)$request->user()->getAuthIdentifier(),$permission),403,'Permission insuffisante.'); return $next($request); } }
