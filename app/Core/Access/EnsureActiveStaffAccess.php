<?php

namespace App\Core\Access;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveStaffAccess
{
    public function handle(Request $request, Closure $next, string $panelId = 'crm'): Response
    {
        $user = $request->user();

        if ($user && ! ($user->is_active ?? true)) {
            Auth::logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                abort(403, 'Your account has been deactivated.');
            }

            return redirect()->route("filament.{$panelId}.auth.login");
        }

        return $next($request);
    }
}
