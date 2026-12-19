<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\EmailVerificationRequestMailable;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

/**
 * Legacy passwordless sign-up flow for `users`:
 *   check-identifier -> send-otp -> verify-otp -> setup-password
 *
 * Hardening vs. the previous version:
 *  - OTPs come from random_int() instead of rand()
 *  - verify-otp is single-use and limited to 5 wrong attempts per user
 *  - setup-password now REQUIRES a successful verify-otp first and only works
 *    for accounts that have no password yet (before, anyone could set the
 *    password of any account)
 *  - the old duplicate "-b" endpoints (which cached the OTP under a guessable
 *    reverse-lookup key) were removed
 */
class BasicController extends Controller
{
    private const OTP_MINUTES = 10;
    private const MAX_ATTEMPTS = 5;

    private function findUser(string $identifier): ?User
    {
        return filter_var($identifier, FILTER_VALIDATE_EMAIL)
            ? User::where('email', $identifier)->first()
            : User::where('phone', $identifier)->first();
    }

    public function checkIdentifier2(Request $request)
    {
        $request->validate(['identifier' => 'required|string']);

        $user = $this->findUser($request->identifier);

        if (! $user) {
            return response()->json(['message' => 'Email or Phone not registered'], 404);
        }

        return response()->json([
            'exists'        => true,
            'hasPassword'   => ! empty($user->password),
            'redirectToOtp' => empty($user->password),
        ]);
    }

    public function sendOtp2(Request $request)
    {
        $request->validate(['identifier' => 'required|string']);

        $user = $this->findUser($request->identifier);

        if (! $user) {
            return response()->json(['message' => 'No account found'], 404);
        }

        if (! is_null($user->password)) {
            return response()->json(['message' => 'This account uses a password'], 400);
        }

        $otp = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes(self::OTP_MINUTES);

        Cache::put("otp_user_{$user->id}", Hash::make($otp), $expiresAt);
        Cache::forget("otp_attempts_{$user->id}");
        Cache::forget("otp_verified_{$user->id}");

        // SMS delivery is not implemented, so phone identifiers fall back to e-mail.
        Mail::to($user->email)->send(new EmailVerificationRequestMailable($user, $otp, self::OTP_MINUTES));

        return response()->json(['status' => 'success', 'message' => 'OTP sent successfully']);
    }

    public function verifyOtp2(Request $request)
    {
        $request->validate([
            'identifier' => 'required|string',
            'otp'        => 'required|numeric|digits:6',
        ]);

        $user = $this->findUser($request->identifier);

        if (! $user) {
            return response()->json(['message' => 'Invalid identifier'], 404);
        }

        $attemptsKey = "otp_attempts_{$user->id}";
        $attempts = (int) Cache::get($attemptsKey, 0);

        if ($attempts >= self::MAX_ATTEMPTS) {
            return response()->json(['message' => 'Too many attempts. Request a new code.'], 429);
        }

        $hash = Cache::get("otp_user_{$user->id}");

        if (! $hash || ! Hash::check((string) $request->otp, $hash)) {
            Cache::put($attemptsKey, $attempts + 1, now()->addMinutes(self::OTP_MINUTES));

            return response()->json(['message' => 'Invalid OTP'], 400);
        }

        Cache::forget("otp_user_{$user->id}");
        Cache::forget($attemptsKey);
        Cache::put("otp_verified_{$user->id}", true, now()->addMinutes(15));

        return response()->json(['message' => 'OTP verified successfully']);
    }

    public function setupPassword2(Request $request)
    {
        $request->validate([
            'identifier' => 'required|string',
            'password'   => 'required|string|min:8|confirmed',
        ]);

        $user = $this->findUser($request->identifier);

        if (! $user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        if (! is_null($user->password) || ! Cache::pull("otp_verified_{$user->id}")) {
            return response()->json(['message' => 'Verify your OTP before setting a password.'], 403);
        }

        $user->password = $request->password; // hashed by the model cast
        $user->save();

        return response()->json(['message' => 'Password set successfully']);
    }
}
