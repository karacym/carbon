<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ($message = self::blockReason($user))) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => $message]);
        }

        return $next($request);
    }

    public static function blockReason(User $user): ?string
    {
        if (! $user->is_active) {
            return 'Hesabınız devre dışı bırakılmış. Lütfen yöneticinizle iletişime geçin.';
        }

        if ($user->role === 'company' && $user->company?->isSuspended()) {
            return 'Kurum hesabınız askıya alınmış. Lütfen destek ekibimizle iletişime geçin.';
        }

        return null;
    }
}
