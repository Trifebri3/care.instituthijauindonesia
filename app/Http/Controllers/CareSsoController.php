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
        $portalUrl = rtrim((string) config('services.portal.url', 'https://program.instituthijauindonesia.or.id'), '/');
        return redirect()->away($portalUrl . '/sso/care');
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
            $portalRolesList = collect($portalUser['roles'] ?? [])->map(fn ($r) => Str::lower((string) $r))->all();
            $emailLower = Str::lower((string) $portalUser['email']);
            $itOfficialEmails = [
                Str::lower((string) config('services.care_emails.official_it', 'dti@instituthijauindonesia.or.id')),
                Str::lower((string) config('services.care_emails.innovation', 'innovation@instituthijauindonesia.or.id')),
                Str::lower((string) config('services.care_emails.rnd', 'rnd@instituthijauindonesia.or.id')),
                Str::lower((string) config('services.care_emails.it_support', 'itsupport@instituthijauindonesia.or.id')),
            ];

            $careRole = 'public_user';
            if (str_contains($portalRole, 'super') || in_array('super admin', $portalRolesList, true) || in_array($emailLower, $itOfficialEmails, true)) {
                $careRole = 'super_admin';
            } elseif (str_contains($portalRole, 'admin') || in_array('admin program', $portalRolesList, true)) {
                $careRole = 'department_admin';
            }

            $managedProgramIds = collect($portalUser['managed_program_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->values()
                ->all();

            $programDeptId = $careRole === 'department_admin'
                ? \App\Models\Department::where('code', 'PROGRAM')->value('id')
                : null;

            $user = User::updateOrCreate(
                ['email' => $portalUser['email']],
                [
                    'name' => $portalUser['name'] ?? 'Pengguna IHI',
                    'password' => bcrypt(Str::random(32)),
                    'role' => $careRole,
                    'managed_program_ids' => $managedProgramIds,
                    ...($programDeptId ? ['department_id' => $programDeptId] : []),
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
