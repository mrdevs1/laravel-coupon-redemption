
<?php

namespace Tests\Feature;

use App\Exceptions\CouponUnavailableException;
use App\Services\CouponRedemptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CouponRedemptionTest extends TestCase
{
    use RefreshDatabase;

    private CouponRedemptionService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(CouponRedemptionService::class);

        $this->travelTo(now()->setDate(2026, 12, 23)->setTime(12, 0));
    }

    private function createCoupon(array $attributes = []): int
    {
        return DB::table('coupon_codes')->insertGetId(array_merge([
            'code' => 'WELCOME10',
            'is_active' => true,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDays(7),
            'max_redemptions' => 10,
            'per_customer_limit' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }

    public function test_it_redeems_an_available_coupon(): void
    {
        $couponId = $this->createCoupon();

        $redemptionId = $this->service->redeem(
            'WELCOME10',
            'customer-1'
        );

        $this->assertDatabaseHas('coupon_redemptions', [
            'id' => $redemptionId,
            'coupon_code_id' => $couponId,
            'customer_key' => 'customer-1',
        ]);
    }

    public function test_it_normalizes_coupon_codes(): void
    {
        $this->createCoupon();

        $redemptionId = $this->service->redeem(
            ' welcome10 ',
            'customer-1'
        );

        $this->assertDatabaseHas('coupon_redemptions', [
            'id' => $redemptionId,
        ]);
    }

    public function test_it_rejects_an_unknown_coupon(): void
    {
        $this->expectException(CouponUnavailableException::class);

        $this->service->redeem('UNKNOWN', 'customer-1');
    }

    public function test_it_rejects_an_inactive_coupon(): void
    {
        $this->createCoupon(['is_active' => false]);

        $this->expectException(CouponUnavailableException::class);

        $this->service->redeem('WELCOME10', 'customer-1');
    }

    public function test_it_rejects_a_coupon_that_has_not_started(): void
    {
        $this->createCoupon([
            'starts_at' => now()->addDay(),
        ]);

        $this->expectException(CouponUnavailableException::class);

        $this->service->redeem('WELCOME10', 'customer-1');
    }

    public function test_it_rejects_an_expired_coupon(): void
    {
        $this->createCoupon([
            'expires_at' => now()->subDay(),
        ]);

        $this->expectException(CouponUnavailableException::class);

        $this->service->redeem('WELCOME10', 'customer-1');
    }

    public function test_it_enforces_the_global_redemption_limit(): void
    {
        $couponId = $this->createCoupon([
            'max_redemptions' => 1,
            'per_customer_limit' => null,
        ]);

        DB::table('coupon_redemptions')->insert([
            'coupon_code_id' => $couponId,
            'customer_key' => 'customer-1',
            'redeemed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(CouponUnavailableException::class);

        $this->service->redeem('WELCOME10', 'customer-2');
    }

    public function test_it_enforces_the_per_customer_limit(): void
    {
        $couponId = $this->createCoupon();

        DB::table('coupon_redemptions')->insert([
            'coupon_code_id' => $couponId,
            'customer_key' => 'customer-1',
            'redeemed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(CouponUnavailableException::class);

        $this->service->redeem('WELCOME10', 'customer-1');
    }

    public function test_different_customers_can_use_the_same_coupon(): void
    {
        $this->createCoupon([
            'max_redemptions' => 10,
            'per_customer_limit' => 1,
        ]);

        $this->service->redeem('WELCOME10', 'customer-1');
        $this->service->redeem('WELCOME10', 'customer-2');

        $this->assertDatabaseCount('coupon_redemptions', 2);
    }

    public function test_it_rejects_an_empty_customer_key(): void
    {
        $this->createCoupon();

        $this->expectException(\InvalidArgumentException::class);

        $this->service->redeem('WELCOME10', ' ');
    }
}
