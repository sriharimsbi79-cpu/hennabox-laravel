<?php

namespace Tests\Unit;

use App\Support\OrderRef;
use App\Support\Phone;
use PHPUnit\Framework\TestCase;

class PhoneAndRefTest extends TestCase
{
    public function test_phone_numbers_are_cleaned_like_the_old_app(): void
    {
        $this->assertSame('9876543210', Phone::clean('9876543210'));
        $this->assertSame('9876543210', Phone::clean('+91 98765 43210'));
        $this->assertSame('9876543210', Phone::clean('919876543210'));
        $this->assertSame('9876543210', Phone::clean('09876543210'));
        $this->assertSame('6123456789', Phone::clean('612-345-6789'));
        $this->assertNull(Phone::clean('5876543210'));   // must start 6-9
        $this->assertNull(Phone::clean('98765'));
        $this->assertNull(Phone::clean(''));
        $this->assertNull(Phone::clean(null));
        $this->assertSame('+91 98765 43210', Phone::pretty('9876543210'));
    }

    public function test_order_refs_are_cleaned(): void
    {
        $this->assertSame('HB-1A2B3C', OrderRef::clean('HB-1A2B3C'));
        $this->assertSame('HB-1A2B3C', OrderRef::clean(' hb-1a2b3c '));
        $this->assertSame('HB-1A2B3C', OrderRef::clean('hb 1a2b3c'));
        $this->assertSame('HB-1A2B3C', OrderRef::clean('1a2b3c'));
        $this->assertNull(OrderRef::clean('HB-'));
        $this->assertNull(OrderRef::clean('abc'));
        $this->assertNull(OrderRef::clean(null));
    }
}
