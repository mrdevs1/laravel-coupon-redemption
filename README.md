# Laravel Coupon Redemption

A lightweight Laravel service for validating and redeeming coupon codes.

It checks coupon availability, expiry dates, global redemption limits, and per-customer usage limits before recording a redemption.

## Features

- Validate coupon codes.
- Check whether a coupon is active.
- Check start and expiry dates.
- Enforce global redemption limits.
- Enforce per-customer redemption limits.
- Track successful redemptions.
- Use database transactions and row-level locking.

## Requirements

- PHP 8.3 or later
- Laravel 13.x
- MySQL or PostgreSQL recommended for concurrent redemption workloads.

## Installation

Copy the files into their corresponding directories.

Run the migration:

```bash
php artisan migrate
```

## Creating a Coupon

Create a coupon record:

```php
use Illuminate\Support\Facades\DB;

DB::table('coupon_codes')->insert([
    'code' => 'WELCOME10',
    'is_active' => true,
    'starts_at' => now(),
    'expires_at' => now()->addDays(30),
    'max_redemptions' => 100,
    'per_customer_limit' => 1,
    'created_at' => now(),
    'updated_at' => now(),
]);
```

A `null` value for either redemption limit means unlimited usage for that limit.

## Redeeming a Coupon

```php
use App\Services\CouponRedemptionService;

$redemptionId = app(CouponRedemptionService::class)->redeem(
    code: 'WELCOME10',
    customerKey: 'customer-123'
);
```

The service returns the newly created redemption ID.

## Handling Unavailable Coupons

If a coupon is invalid, inactive, expired, not yet available, or has reached a usage limit, the service throws:

```php
App\Exceptions\CouponUnavailableException
```

Example:

```php
try {
    $redemptionId = app(CouponRedemptionService::class)->redeem(
        'WELCOME10',
        'customer-123'
    );
} catch (\App\Exceptions\CouponUnavailableException $exception) {
    // Return an appropriate validation response.
}
```

## Running Tests

```bash
php artisan test --filter=CouponRedemptionTest
```

## Important Notes

- Customer keys must be stable identifiers for the same customer.
- The service records coupon usage but does not calculate discounts or process payments.
- Coupon redemption should be performed within the same business workflow that applies the discount.
- Row-level locking is database-engine dependent. Test concurrency using the same database engine as production.
- Coupon management endpoints should be protected by appropriate authorization.

## License

MIT
