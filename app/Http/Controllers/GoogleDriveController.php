<?php

namespace App\Http\Controllers;

use App\Services\GoogleDriveService;
use App\Support\Rbac;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Menghubungkan aplikasi ke Google Drive (OAuth). Hanya Super Admin yang boleh menghubungkan ulang,
 * karena akun yang dipilih menjadi tempat seluruh file media disimpan.
 */
class GoogleDriveController extends Controller
{
    public function login(GoogleDriveService $google)
    {
        abort_unless(Rbac::isSuper(auth()->user()), 403);

        $state = Str::random(40);
        session(['google_oauth_state' => $state]);

        $client = $google->client();
        $client->setState($state);

        return redirect($client->createAuthUrl());
    }

    public function callback(Request $request, GoogleDriveService $google)
    {
        abort_unless(Rbac::isSuper(auth()->user()), 403);

        $state = (string) session()->pull('google_oauth_state', '');

        if ($state === '' || !hash_equals($state, (string) $request->query('state'))) {
            return response()->json(['message' => 'Permintaan tidak valid (state tidak cocok). Ulangi dari /google/login.'], 400);
        }

        if ($request->has('error') || !$request->filled('code')) {
            return response()->json([
                'message' => 'Otorisasi Google dibatalkan atau tidak valid.',
                'error'   => $request->get('error'),
            ], 400);
        }

        $token = $google->client()->fetchAccessTokenWithAuthCode($request->code);

        if (isset($token['error'])) {
            return response()->json($token, 400);
        }

        // Google hanya mengirim refresh_token saat consent; bila kosong, pertahankan yang lama.
        $token['refresh_token'] = $token['refresh_token'] ?? \App\Models\GoogleToken::value('refresh_token');

        if (empty($token['refresh_token'])) {
            return response()->json([
                'message' => 'Google tidak mengirim refresh token. Cabut akses aplikasi di myaccount.google.com/permissions lalu hubungkan ulang.',
            ], 400);
        }

        $row   = $google->persistToken($token);
        $email = null;

        try {
            $email = $google->ping()['email'] ?? null;
            $email && $row->update(['email' => $email]);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'message' => 'Google Drive berhasil dihubungkan.',
            'email'   => $email,
        ]);
    }
}