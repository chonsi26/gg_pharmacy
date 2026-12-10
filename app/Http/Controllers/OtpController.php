<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OtpController extends Controller
{
    public function __construct(private OtpService $otp) {}

    /** POST /otp/verify  { code: "123456" } */
    public function verify(Request $request): JsonResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return $this->sessionExpired();
        }

        $code = preg_replace('/\D+/', '', (string) $request->input('code'));
        if (strlen($code) !== OtpService::LENGTH) {
            return response()->json(['message' => 'Please enter the ' . OtpService::LENGTH . '-digit code.'], 422);
        }

        $result = $this->otp->verify($user, $code);

        switch ($result['status']) {
            case 'ok':
                Auth::login($user);
                $request->session()->forget('otp');
                $request->session()->regenerate();

                return response()->json(['status' => 'verified', 'redirect' => route('home')]);

            case 'invalid':
                $left = $result['remaining'];

                return response()->json([
                    'message' => $left > 0
                        ? "Incorrect code. You have {$left} " . ($left === 1 ? 'attempt' : 'attempts') . ' left.'
                        : 'Too many incorrect attempts. Please request a new code.',
                ], 422);

            case 'expired':
                return response()->json(['message' => 'This code has expired. Please request a new one.'], 422);

            case 'locked':
                return response()->json(['message' => 'Too many incorrect attempts. Please request a new code.'], 422);

            default: // missing
                return response()->json(['message' => 'No active code found. Please request a new one.'], 422);
        }
    }

    /** POST /otp/resend */
    public function resend(Request $request): JsonResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return $this->sessionExpired();
        }

        $wait = $this->otp->secondsUntilResend($user);
        if ($wait > 0) {
            return response()->json([
                'message'   => "Please wait {$wait} seconds before requesting another code.",
                'resend_in' => $wait,
            ], 429);
        }

        $result = $this->otp->issue($user);

        if (! $result['sent']) {
            return response()->json([
                'message'    => 'We could not send the SMS right now. Please try again in a moment.',
                'resend_in'  => OtpService::RESEND_COOLDOWN_SECONDS,
                'expires_in' => OtpService::TTL_MINUTES * 60,
            ], 502);
        }

        return response()->json([
            'status'     => 'sent',
            'message'    => 'A new code has been sent.',
            'resend_in'  => OtpService::RESEND_COOLDOWN_SECONDS,
            'expires_in' => OtpService::TTL_MINUTES * 60,
        ]);
    }

    /** The not-yet-verified account that registered (or tried to log in) in this browser session. */
    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('otp.user_id');

        return $id ? User::whereKey($id)->whereNull('phone_verified_at')->first() : null;
    }

    private function sessionExpired(): JsonResponse
    {
        return response()->json([
            'message'         => 'Your session expired. Please log in with your phone number to get a new code.',
            'session_expired' => true,
        ], 409);
    }
}
