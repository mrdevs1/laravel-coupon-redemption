
<?php

namespace App\Exceptions;

use RuntimeException;

class CouponUnavailableException extends RuntimeException
{
    public function __construct(string $message = 'Coupon is unavailable.')
    {
        parent::__construct($message);
    }
}
