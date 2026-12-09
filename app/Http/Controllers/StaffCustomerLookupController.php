<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Phone-number lookup for the Staff Add Order (manual) modal (mirrors AdminCustomerLookupController).
 *
 * Kept separate from StaffOrdersController on purpose: the modal needs to know
 * whether a phone number already belongs to a registered account BEFORE it
 * submits, so it can send only that account's id instead of new customer data.
 */
class StaffCustomerLookupController extends Controller
{
    public function byPhone(Request $request): JsonResponse
    {
        $variants = $this->variants((string) $request->query('phone', ''));

        if (! $variants) {
            return response()->json(['found' => false]);
        }

        // withTrashed so a deleted account is reported instead of silently
        // colliding with the unique contact_number when a "new" one is created.
        $user = User::withTrashed()->whereIn('contact_number', $variants)->first();

        if (! $user) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found'      => true,
            'usable'     => (bool) $user->is_active && $user->deleted_at === null,
            'id'         => $user->id,
            'first_name' => $user->first_name,
            'last_name'  => $user->last_name,
            'full_name'  => $user->full_name,
        ]);
    }

    /**
     * Every way the same number may be stored: as typed (normalised), with or
     * without "+", and the PH 09XXXXXXXXX / 639XXXXXXXXX / +639XXXXXXXXX forms.
     *
     * @return list<string>
     */
    private function variants(string $phone): array
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if ($digits === '') {
            return [];
        }

        $set = [$digits, '+' . $digits];

        if (strlen($digits) === 11 && str_starts_with($digits, '09')) {
            $intl  = '63' . substr($digits, 1);
            $set[] = $intl;
            $set[] = '+' . $intl;
        } elseif (strlen($digits) === 12 && str_starts_with($digits, '639')) {
            $set[] = '0' . substr($digits, 2);
        }

        return array_values(array_unique($set));
    }
}
