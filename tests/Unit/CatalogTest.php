<?php

namespace Tests\Unit;

use App\Support\Catalog;
use PHPUnit\Framework\TestCase;

class CatalogTest extends TestCase
{
    public function test_rupees_use_indian_grouping(): void
    {
        $this->assertSame('₹0', Catalog::rupees(0));
        $this->assertSame('₹199', Catalog::rupees(199));
        $this->assertSame('₹1,549', Catalog::rupees(1549));
        $this->assertSame('₹12,345', Catalog::rupees(12345));
        $this->assertSame('₹1,23,456', Catalog::rupees(123456));
        $this->assertSame('₹12,34,567', Catalog::rupees(1234567));
    }

    public function test_hour_labels(): void
    {
        $this->assertSame('6 AM', Catalog::hourLabel(6));
        $this->assertSame('12 PM', Catalog::hourLabel(12));
        $this->assertSame('9 PM', Catalog::hourLabel(21));
        $this->assertSame('12 AM', Catalog::hourLabel(0));
    }
}
