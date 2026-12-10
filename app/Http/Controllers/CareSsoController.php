<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class CareSsoController extends Controller
{
    public function redirectToPortal()
    {
        $portalUrl = (string) config('services.portal.url', 'https://program.instituthijauindonesia.or.id');
        return redirect()->away($portalUrl . '/sso/authorize?redirect=' . urlencode(route('sso.callback')));
    }

    public function callback(Request $request)
    {
        $token = trim((string) $request->query('token', ''));
        if ($token === '') {
            return redirect()->route('login')->withErrors(['email' => 'Token SSO tidak ditemukan.']);
        }

        $portalUrl = (string) config('services.portal.url', 'https://program.instituthijauindonesia.or.id');
        $apiKey = (string) config('services.portal.api_key', '');

        try {
            $resp = Http::timeout(6)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-LMS-API-KEY' => $apiKey,
                ])
                ->post($portalUrl . '/api/sso/validate', ['token' => $token]);

            if (!$resp->successful()) {
                return redirect()->route('login')->withErrors(['email' => 'Token SSO tidak valid atau sudah kedaluwarsa.']);
            }

            $data = $resp->json();
            $portalUser = $data['user'] ?? $data['data']['user'] ?? $data;

            if (empty($portalUser['email'])) {
                return redirect()->route('login')->withErrors(['email' => 'Data email dari SSO Portal tidak tersedia.']);
            }

            $portalRole = Str::lower((string) ($portalUser['role'] ?? $portalUser['status'] ?? 'peserta'));
            $isOfficial = str_ends_with(Str::lower($portalUser['email']), '@instituthijauindonesia.or.id');

            $careRole = 'public_user';
            if (str_contains($portalRole, 'super') || $isOfficial) {
                $careRole = 'super_admin';
            } elseif (str_contains($portalRole, 'admin')) {
                $careRole = 'department_admin';
            }

            $user = User::updateOrCreate(
                ['email' => $portalUser['email']],
                [
                    'name' => $portalUser['name'] ?? 'Pengguna IHI',
                    'password' => bcrypt(Str::random(32)),
                    'role' => $careRole,
                ]
            );

            Auth::login($user, true);
            $request->session()->regenerate();

            if ($careRole === 'public_user') {
                return redirect()->route('care.public.my-tickets');
            }

            return redirect()->route('care.admin.dashboard');
        } catch (\Throwable $e) {
            return redirect()->route('login')->withErrors(['email' => 'Gagal memvalidasi SSO Portal: ' . $e->getMessage()]);
        }
    }
}
