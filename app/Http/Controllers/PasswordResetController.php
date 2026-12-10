<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\OtpService;
use App\Services\SmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * "Forgot password" flow, all JSON:
 *   1. sendCode()   phone number  -> OTP SMS
 *   2. verifyCode() OTP           -> session flag "verified"
 *   3. reset()      new password  -> saved, then the user logs in normally
 */
class PasswordResetController extends Controller
{
    /** After the code is accepted, the user has this long to choose a new password. */
    private const RESET_WINDOW_MINUTES = 10;

    private const PURPOSE = OtpService::PURPOSE_PASSWORD_RESET;

    public function __construct(private OtpService $otp) {}

    /** POST /forgot-password/send  { contact_number } */
    public function sendCode(Request $request): JsonResponse
    {
        $phone = $this->normalizePhone((string) $request->input('contact_number'));

        if ($phone === '' || ! preg_match('/^\+?[0-9]{7,15}$/', $phone)) {
            return response()->json(['message' => 'Please enter a valid phone number (e.g. 09XXXXXXXXX).'], 422);
        }

        $user = $this->findUser($phone);
        $resendIn = OtpService::RESEND_COOLDOWN_SECONDS;

        if ($user) {
            $wait = $this->otp->secondsUntilResend($user, self::PURPOSE);

            if ($wait > 0) {
                $resendIn = $wait; // a code was just sent: don't send another one
            } elseif (! $this->otp->issue($user, self::PURPOSE)['sent']) {
                return response()->json(['message' => 'We could not send the SMS right now. Please try again in a moment.'], 502);
            }
        }

        // Same answer whether or not the number belongs to an account, so this form can't be used
        // to find out who is registered. (With no account nothing is sent and no code can ever match.)
        $request->session()->put('pw_reset', [
            'user_id'      => $user?->id,
            'phone_masked' => OtpService::maskPhone($phone),
            'verified_at'  => null,
        ]);

        return response()->json([
            'status'       => 'ok',
            'phone_masked' => OtpService::maskPhone($phone),
            'expires_in'   => OtpService::TTL_MINUTES * 60,
            'resend_in'    => $resendIn,
        ]);
    }

    /** POST /forgot-password/resend */
    public function resend(Request $request): JsonResponse
    {
        $state = $request->session()->get('pw_reset');
        if (! $state) {
            return $this->sessionExpired();
        }

        $user = $state['user_id'] ? User::find($state['user_id']) : null;

        if ($user) {
            $wait = $this->otp->secondsUntilResend($user, self::PURPOSE);
            if ($wait > 0) {
                return response()->json([
                    'message'   => "Please wait {$wait} seconds before requesting another code.",
                    'resend_in' => $wait,
                ], 429);
            }

            if (! $this->otp->issue($user, self::PURPOSE)['sent']) {
                return response()->json([
                    'message'   => 'We could not send the SMS right now. Please try again in a moment.',
                    'resend_in' => OtpService::RESEND_COOLDOWN_SECONDS,
                ], 502);
            }
        }

        return response()->json([
            'status'     => 'sent',
            'message'    => 'A new code has been sent.',
            'resend_in'  => OtpService::RESEND_COOLDOWN_SECONDS,
            'expires_in' => OtpService::TTL_MINUTES * 60,
        ]);
    }

    /** POST /forgot-password/verify  { code } */
    public function verifyCode(Request $request): JsonResponse
    {
        $state = $request->session()->get('pw_reset');
        if (! $state) {
            return $this->sessionExpired();
        }

        $code = preg_replace('/\D+/', '', (string) $request->input('code'));
        if (strlen($code) !== OtpService::LENGTH) {
            return response()->json(['message' => 'Please enter the ' . OtpService::LENGTH . '-digit code.'], 422);
        }

        $user = $state['user_id'] ? User::find($state['user_id']) : null;
        if (! $user) {
            return response()->json(['message' => 'Incorrect code. Please check the SMS and try again.'], 422);
        }

        $result = $this->otp->verify($user, $code, self::PURPOSE);

        if ($result['status'] === 'ok') {
            $state['verified_at'] = now()->timestamp;
            $request->session()->put('pw_reset', $state);

            return response()->json(['status' => 'verified']);
        }

        return response()->json(['message' => $this->failureMessage($result)], 422);
    }

    /** POST /forgot-password/reset  { password, password_confirmation } */
    public function reset(Request $request): JsonResponse
    {
        $state = $request->session()->get('pw_reset');
        $user  = $state && $state['user_id'] ? User::find($state['user_id']) : null;

        $verifiedAt = $state['verified_at'] ?? null;
        if (! $user || ! $verifiedAt || now()->timestamp - $verifiedAt > self::RESET_WINDOW_MINUTES * 60) {
            $request->session()->forget('pw_reset');

            return $this->sessionExpired('Your reset session expired. Please start again.');
        }

        $request->validate(
            ['password' => ['required', 'confirmed', Password::min(8)]],
            [
                'password.required'  => 'Please enter a new password.',
                'password.confirmed' => 'The passwords do not match.',
            ],
        );

        $user->forceFill([
            'password'       => Hash::make($request->input('password')),
            'remember_token' => Str::random(60), // signs out "remember me" cookies on other devices
        ])->save();

        $request->session()->forget('pw_reset');
        $request->session()->flash('password_reset_success', true);

        return response()->json(['status' => 'reset', 'redirect' => route('home')]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function findUser(string $phone): ?User
    {
        return User::whereIn('contact_number', array_unique([
            $phone,
            SmsService::formatNumber($phone, 'local'),
            SmsService::formatNumber($phone, 'e164'),
        ]))->first();
    }

    /** Strip spaces, dashes, dots and brackets; keep digits and a leading "+". (Same rule as AuthController.) */
    private function normalizePhone(string $phone): string
    {
        $phone = trim($phone);
        $plus  = str_starts_with($phone, '+') ? '+' : '';

        return $plus . preg_replace('/\D+/', '', $phone);
    }

    private function failureMessage(array $result): string
    {
        return match ($result['status']) {
            'invalid' => $result['remaining'] > 0
                ? "Incorrect code. You have {$result['remaining']} " . ($result['remaining'] === 1 ? 'attempt' : 'attempts') . ' left.'
                : 'Too many incorrect attempts. Please request a new code.',
            'expired' => 'This code has expired. Please request a new one.',
            'locked'  => 'Too many incorrect attempts. Please request a new code.',
            default   => 'No active code found. Please request a new one.',
        };
    }

    private function sessionExpired(string $message = 'Your session expired. Please start again.'): JsonResponse
    {
        return response()->json(['message' => $message, 'session_expired' => true], 409);
    }
}
