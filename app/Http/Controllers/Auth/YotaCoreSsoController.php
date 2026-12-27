<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class YotaCoreSsoController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $nonce = Str::random(40);
        $codeVerifier = Str::random(64);
        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        $request->session()->put([
            'adm_oidc_state' => $state,
            'adm_oidc_nonce' => $nonce,
            'adm_oidc_code_verifier' => $codeVerifier,
        ]);

        $kc = config('yota.keycloak');
        $params = [
            'client_id' => $kc['client_id'],
            'redirect_uri' => $kc['redirect_uri'],
            'response_type' => 'code',
            'scope' => 'openid profile email',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
            'kc_idp_hint' => $kc['idp_hint'] ?: 'google',
        ];

        $authUrl = sprintf(
            '%s/realms/%s/protocol/openid-connect/auth?%s',
            $kc['base_url'],
            $kc['realm'],
            http_build_query($params)
        );

        return redirect()->away($authUrl);
    }

    public function callback(Request $request): RedirectResponse
    {
        $expectedState = $request->session()->pull('adm_oidc_state');
        $codeVerifier = $request->session()->pull('adm_oidc_code_verifier');

        abort_if(! $expectedState || $request->query('state') !== $expectedState, 403, 'Invalid OIDC state.');
        abort_if(! $request->filled('code'), 400, 'Missing authorization code.');

        $kc = config('yota.keycloak');
        $tokenResponse = Http::asForm()->timeout(10)->post(
            sprintf('%s/realms/%s/protocol/openid-connect/token', $kc['base_url'], $kc['realm']),
            [
                'grant_type' => 'authorization_code',
                'client_id' => $kc['client_id'],
                'client_secret' => $kc['client_secret'],
                'redirect_uri' => $kc['redirect_uri'],
                'code' => $request->query('code'),
                'code_verifier' => $codeVerifier,
            ]
        );

        abort_unless($tokenResponse->successful(), 401, 'OIDC token exchange failed.');

        $accessToken = (string) ($tokenResponse->json('access_token') ?? '');
        $info = Http::withToken($accessToken)->timeout(5)
            ->get(sprintf('%s/realms/%s/protocol/openid-connect/userinfo', $kc['base_url'], $kc['realm']))
            ->throw()
            ->json();

        $email = strtolower(trim((string) ($info['email'] ?? '')));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user) {
            return redirect('/')->withErrors([
                'email' => "Akun {$email} belum terdaftar di SIYOTA ADM. Hubungi Admin untuk undangan akses ADM.",
            ]);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function backchannelLogout(Request $request): Response
    {
        $logoutToken = (string) $request->input('logout_token', '');
        abort_if($logoutToken === '', 400);
        $parts = explode('.', $logoutToken);
        $claims = count($parts) === 3 ? (json_decode((string) base64_decode(strtr($parts[1], '-_', '+/')), true) ?? []) : [];
        if (! empty($claims['sid'])) {
            Cache::put("oidc_revoked_sid:{$claims['sid']}", true, now()->addHours(12));
        }

        return response('', 204);
    }

    public function internalStatus(Request $request): JsonResponse
    {
        $token = (string) $request->header('X-SIYOTA-SERVICE-KEY', '');
        abort_unless($token !== '' && hash_equals((string) config('yota.service_token'), $token), 401, 'Unauthorized service token.');

        return response()->json([
            'service' => 'siyota-adm',
            'status' => 'connected',
            'users_count' => User::count(),
        ]);
    }
}
