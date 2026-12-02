<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    public function handle(Request $request, Closure $next, string $scope): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            return redirect()->route('login');
        }

        if ($scope === 'staff' && ! $user->isStaff()) {
            abort(403, 'غير مصرح لك بالدخول إلى لوحة إدارة المطبعة.');
        }

        if ($scope === 'customer' && $user->role !== 'customer') {
            abort(403, 'هذه الصفحة مخصصة لبوابة العملاء.');
        }

        return $next($request);
    }
}
