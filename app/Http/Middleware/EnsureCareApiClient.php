<?php

namespace App\Http\Middleware;

use App\Models\ApiClient;
use App\Services\CareService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCareApiClient
{
    public function handle(Request $request, Closure $next): Response
    {
        app(CareService::class)->ensureDefaults();

        $key = (string) ($request->header('X-CARE-CLIENT-KEY') ?? $request->bearerToken() ?? '');
        if ($key === '') {
            return response()->json([
                'success' => false,
                'message' => 'Header X-CARE-CLIENT-KEY wajib disertakan.',
            ], 401);
        }

        $client = ApiClient::where('api_key_hash', hash('sha256', $key))
            ->where('is_active', true)
            ->first();

        if (!$client) {
            return response()->json([
                'success' => false,
                'message' => 'Kredensial API Client CARE tidak valid atau nonaktif.',
            ], 403);
        }

        $request->attributes->set('care_api_client', $client);

        return $next($request);
    }
}
