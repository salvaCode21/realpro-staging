<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Verifies a Firebase Auth ID token (issued after a successful Firebase Phone Auth OTP) and
 * returns the verified phone number. Follows Firebase's documented checks for verifying ID
 * tokens with a third-party JWT library: RS256 signature against Google's published
 * securetoken certificates, aud = project id, iss = securetoken.google.com/<project id>,
 * non-empty sub, auth_time in the past, not expired. Needs only the project id, no service
 * account key.
 */
class FirebaseTokenVerifier
{
    private const CERTS_URL = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';

    /** @return array{uid: string, phone: string} phone is E.164, e.g. +919876543210 */
    public function verify(string $idToken): array
    {
        $projectId = config('services.firebase.project_id');
        if (!$projectId) {
            throw new RuntimeException('FIREBASE_PROJECT_ID is not configured.');
        }

        $keys = [];
        foreach ($this->certificates() as $kid => $cert) {
            $keys[$kid] = new Key($cert, 'RS256');
        }

        JWT::$leeway = 60;
        $claims = JWT::decode($idToken, $keys); // checks signature, exp, iat/nbf

        if (($claims->aud ?? null) !== $projectId) {
            throw new RuntimeException('Token audience mismatch.');
        }
        if (($claims->iss ?? null) !== "https://securetoken.google.com/{$projectId}") {
            throw new RuntimeException('Token issuer mismatch.');
        }
        if (empty($claims->sub) || !is_string($claims->sub)) {
            throw new RuntimeException('Token has no subject.');
        }
        if (empty($claims->auth_time) || $claims->auth_time > time() + 60) {
            throw new RuntimeException('Token auth_time is invalid.');
        }
        if (($claims->firebase->sign_in_provider ?? null) !== 'phone' || empty($claims->phone_number)) {
            throw new RuntimeException('Token was not issued for a phone sign-in.');
        }

        return ['uid' => $claims->sub, 'phone' => $claims->phone_number];
    }

    /** Google rotates these keys; cache them for as long as Google's Cache-Control allows. */
    private function certificates(): array
    {
        $cached = Cache::get('firebase_securetoken_certs');
        if (is_array($cached) && $cached) {
            return $cached;
        }

        $response = Http::timeout(10)->get(self::CERTS_URL);
        if (!$response->successful() || !is_array($response->json())) {
            throw new RuntimeException('Could not fetch Firebase signing certificates.');
        }

        $ttl = 3600;
        if (preg_match('/max-age=(\d+)/', (string) $response->header('Cache-Control'), $m)) {
            $ttl = max(60, (int) $m[1]);
        }

        $certs = $response->json();
        Cache::put('firebase_securetoken_certs', $certs, $ttl);

        return $certs;
    }
}
