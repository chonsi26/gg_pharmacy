<?php

namespace App\Services;

use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class OtpService
{
    public const PURPOSE_REGISTRATION   = 'registration';
    public const PURPOSE_PASSWORD_RESET = 'password_reset';

    public const LENGTH                  = 6;
    public const TTL_MINUTES             = 5;   // how long a code stays valid
    public const MAX_ATTEMPTS            = 5;   // wrong guesses allowed per code
    public const RESEND_COOLDOWN_SECONDS = 60;

    /**
     * Create a fresh OTP for the user, store it (hashed) with its expiry, and SMS it.
     * Any older unused code for the same purpose is discarded first.
     *
     * @return array{otp: OtpCode, sent: bool}  "sent" is false when the SMS could not be handed to Relay;
     *                                           the code row still exists so the user can press Resend.
     */
    public function issue(User $user, string $purpose = self::PURPOSE_REGISTRATION): array
    {
        $code = str_pad((string) random_int(0, (10 ** self::LENGTH) - 1), self::LENGTH, '0', STR_PAD_LEFT);

        $otp = DB::transaction(function () use ($user, $purpose, $code) {
            OtpCode::where('user_id', $user->id)
                ->where('purpose', $purpose)
                ->whereNull('consumed_at')
                ->delete();

            return OtpCode::create([
                'user_id'        => $user->id,
                'contact_number' => $user->contact_number,
                'purpose'        => $purpose,
                'code_hash'      => $this->hash($user->id, $code),
                'expires_at'     => now()->addMinutes(self::TTL_MINUTES),
                'attempts'       => 0,
            ]);
        });

        return ['otp' => $otp, 'sent' => $this->sendSms($user, $otp, $code, $purpose)];
    }

    /**
     * Check a submitted code.
     *
     * @return array{status: 'ok'|'invalid'|'expired'|'locked'|'missing', remaining: int}
     */
    public function verify(User $user, string $code, string $purpose = self::PURPOSE_REGISTRATION): array
    {
        return DB::transaction(function () use ($user, $code, $purpose) {
            $otp = OtpCode::where('user_id', $user->id)
                ->where('purpose', $purpose)
                ->whereNull('consumed_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $otp) {
                return ['status' => 'missing', 'remaining' => 0];
            }
            if ($otp->isExpired()) {
                return ['status' => 'expired', 'remaining' => 0];
            }
            if ($otp->attempts >= self::MAX_ATTEMPTS) {
                return ['status' => 'locked', 'remaining' => 0];
            }

            $otp->increment('attempts');

            if (! hash_equals($otp->code_hash, $this->hash($user->id, $code))) {
                return ['status' => 'invalid', 'remaining' => max(0, self::MAX_ATTEMPTS - $otp->attempts)];
            }

            $otp->forceFill(['consumed_at' => now()])->save();

            // Only the signup code confirms the phone number; a password-reset code just proves ownership for now.
            if ($purpose === self::PURPOSE_REGISTRATION) {
                $user->forceFill(['phone_verified_at' => now()])->save();
            }

            return ['status' => 'ok', 'remaining' => 0];
        });
    }

    /** Seconds the user must still wait before another code can be requested (0 = can resend). */
    public function secondsUntilResend(User $user, string $purpose = self::PURPOSE_REGISTRATION): int
    {
        $last = OtpCode::where('user_id', $user->id)->where('purpose', $purpose)->latest('id')->first();

        if (! $last) {
            return 0;
        }

        return max(0, $last->created_at->addSeconds(self::RESEND_COOLDOWN_SECONDS)->timestamp - now()->timestamp);
    }

    /** "09171234567" -> "0917****567" */
    public static function maskPhone(string $phone): string
    {
        $len = strlen($phone);

        return $len <= 7 ? $phone : substr($phone, 0, 4) . str_repeat('*', $len - 7) . substr($phone, -3);
    }

    private function hash(int $userId, string $code): string
    {
        return hash_hmac('sha256', $userId . '|' . $code, (string) config('app.key'));
    }

    private function sendSms(User $user, OtpCode $otp, string $code, string $purpose): bool
    {
        $to = SmsService::formatNumber((string) $user->contact_number, 'e164');

        if (! preg_match('/^\+639\d{9}$/', $to)) {
            Log::warning('[OtpService] Not a Philippine mobile number, OTP not sent.', ['user_id' => $user->id]);

            return false;
        }

        $template = $purpose === self::PURPOSE_PASSWORD_RESET
            ? '%s: Your password reset code is %s. It expires in %d minutes. If you did not request this, ignore this message. Never share this code.'
            : '%s: Your verification code is %s. It expires in %d minutes. Never share this code with anyone.';

        $message = sprintf($template, config('app.name'), $code, self::TTL_MINUTES);

        try {
            // One idempotency key per OTP row, and it includes the creation time so it stays unique even if
            // the table is reset in development (ids restart at 1 and "otp-1" would otherwise be reused
            // with a different message, which Relay answers with a conflict or a cached "already sent").
            $key = "otp-{$otp->id}-{$otp->created_at->timestamp}";

            app(RelaySmsClient::class)->sendSms(
                to: $to,
                message: $message,
                idempotencyKey: $key,
                reference: $key,
            );

            return true;
        } catch (Throwable $e) {
            // Never log $message: it contains the code.
            Log::warning('[OtpService] Relay could not send the OTP.', [
                'user_id' => $user->id,
                'otp_id'  => $otp->id,
                'error'   => $e->getMessage(),
            ]);

            return false;
        }
    }
}