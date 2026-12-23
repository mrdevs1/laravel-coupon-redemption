
<?php

namespace App\Services;

use App\Exceptions\CouponUnavailableException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CouponRedemptionService
{
    public function redeem(string $code, string $customerKey): int
    {
        $code = strtoupper(trim($code));
        $customerKey = trim($customerKey);

        if ($code === '') {
            throw new InvalidArgumentException(
                'Coupon code cannot be empty.'
            );
        }

        if ($customerKey === '' || strlen($customerKey) > 191) {
            throw new InvalidArgumentException(
                'Customer key must contain between 1 and 191 characters.'
            );
        }

        return DB::transaction(function () use ($code, $customerKey) {
            $coupon = DB::table('coupon_codes')
                ->where('code', $code)
                ->lockForUpdate()
                ->first();

            if (! $coupon || ! $coupon->is_active) {
                throw new CouponUnavailableException();
            }

            $now = now();

            if (
                $coupon->starts_at !== null
                && $now->lt($coupon->starts_at)
            ) {
                throw new CouponUnavailableException(
                    'Coupon is not available yet.'
                );
            }

            if (
                $coupon->expires_at !== null
                && $now->gt($coupon->expires_at)
            ) {
                throw new CouponUnavailableException(
                    'Coupon has expired.'
                );
            }

            $totalRedemptions = DB::table('coupon_redemptions')
                ->where('coupon_code_id', $coupon->id)
                ->count();

            if (
                $coupon->max_redemptions !== null
                && $totalRedemptions >= $coupon->max_redemptions
            ) {
                throw new CouponUnavailableException(
                    'Coupon redemption limit has been reached.'
                );
            }

            $customerRedemptions = DB::table('coupon_redemptions')
                ->where('coupon_code_id', $coupon->id)
                ->where('customer_key', $customerKey)
                ->count();

            if (
                $coupon->per_customer_limit !== null
                && $customerRedemptions >= $coupon->per_customer_limit
            ) {
                throw new CouponUnavailableException(
                    'Customer redemption limit has been reached.'
                );
            }

            return DB::table('coupon_redemptions')->insertGetId([
                'coupon_code_id' => $coupon->id,
                'customer_key' => $customerKey,
                'redeemed_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, attempts: 3);
    }
}
