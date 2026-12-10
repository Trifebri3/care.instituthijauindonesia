<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCareStaff
{
    private const STAFF_ROLES = [
        'super_admin',
        'service_manager',
        'department_admin',
        'service_agent',
        'tech_support',
        'approver',
        'viewer',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $isOfficial = str_ends_with(strtolower((string) $user->email), '@instituthijauindonesia.or.id');
        if (in_array($user->role, self::STAFF_ROLES, true) || $isOfficial) {
            return $next($request);
        }

        return redirect()->route('care.public.my-tickets')
            ->with('error', 'Halaman ini khusus petugas CARE. Anda diarahkan ke daftar tiket Anda.');
    }
}
