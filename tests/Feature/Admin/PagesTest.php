<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Stock;
use App\Support\AdminScope;

class PagesTest extends AdminTestCase
{
    public function test_dashboard_counts(): void
    {
        $owner = $this->owner();
        $this->order(['soak_start' => now()->subMinutes(5)]);                                   // soak now
        $this->order(['status' => OrderStatus::Soaking]);
        $this->order(['status' => OrderStatus::Ready, 'use_by' => now()->subHour(), 'customer_name' => 'Late Lakshmi']);
        $this->order(['status' => OrderStatus::Collected, 'payment_status' => PaymentStatus::Paid, 'total' => 549]);
        $this->order(['payment_method' => PaymentMethod::Online, 'payment_status' => PaymentStatus::Paid, 'total' => 199, 'status' => OrderStatus::Collected]);
        Stock::create(['location' => 'main', 'size_id' => 'Small', 'qty' => 3]);

        $this->actingAs($owner)->get('/admin')->assertOk()
            ->assertSeeInOrder(['Orders today', '5', 'Soak now', '1', 'Soaking', '1', 'Ready to collect', '1'])
            ->assertSee('₹748')->assertSee('Counter ₹549 · Online ₹199')
            ->assertSee('Past collect-by')->assertSee('Late Lakshmi')
            ->assertSee('Low box stock')->assertSee('Main stock · Small:')
            ->assertSee('data-autorefresh="60"', false);
    }

    public function test_orders_filters_and_search(): void
    {
        $owner = $this->owner();
        $a = $this->order(['customer_name' => 'Anitha', 'phone' => '9876500001']);
        $b = $this->order(['customer_name' => 'Bhavani', 'phone' => '9876500002', 'status' => OrderStatus::Collected]);
        $c = $this->order(['customer_name' => 'Chandra', 'payment_status' => PaymentStatus::RefundDue, 'status' => OrderStatus::Cancelled]);

        $this->actingAs($owner)->get('/admin/orders')->assertSee('Anitha')->assertDontSee('Bhavani')->assertDontSee('Chandra');
        $this->actingAs($owner)->get('/admin/orders?status=collected')->assertSee('Bhavani')->assertDontSee('Anitha');
        $this->actingAs($owner)->get('/admin/orders?status=all&pay=refund')->assertSee('Chandra')->assertDontSee('Anitha');
        $this->actingAs($owner)->get('/admin/orders?status=all&q=00002')->assertSee('Bhavani')->assertDontSee('Anitha');
        $this->actingAs($owner)->get('/admin/orders?status=all&q='.strtolower($a->ref))->assertSee('Anitha')->assertDontSee('Bhavani');
    }

    public function test_owner_can_look_at_one_store(): void
    {
        $owner = $this->owner();
        $this->order(['customer_name' => 'Siva Customer']);
        $this->order(['customer_name' => 'Ramesh Customer', 'store_id' => 'ramesh-store']);

        $this->actingAs($owner)->post('/admin/store-filter', ['store' => 'ramesh-store'])
            ->assertRedirect()->assertSessionHas(AdminScope::SESSION_KEY, 'ramesh-store');
        $this->actingAs($owner)->post('/admin/store-filter', ['store' => 'no-such'])
            ->assertSessionHas(AdminScope::SESSION_KEY, 'all');

        $this->actingAs($owner)->withSession([AdminScope::SESSION_KEY => 'ramesh-store'])
            ->get('/admin/orders')->assertSee('Ramesh Customer')->assertDontSee('Siva Customer');
        $this->actingAs($owner)->withSession([AdminScope::SESSION_KEY => 'all'])
            ->get('/admin/orders')->assertSee('Ramesh Customer')->assertSee('Siva Customer');
    }

    public function test_soak_plan_groups_and_start_all(): void
    {
        $owner = $this->owner();
        $at = now()->addHours(2)->startOfHour();
        $one = $this->order(['soak_start' => $at, 'customer_name' => 'One']);
        $two = $this->order(['soak_start' => $at, 'customer_name' => 'Two', 'store_id' => 'ramesh-store']);
        $other = $this->order(['soak_start' => $at, 'shade_id' => 'Maroon', 'customer_name' => 'Other']);
        $unpaid = $this->order(['soak_start' => $at, 'payment_method' => PaymentMethod::Online, 'customer_name' => 'Unpaid']);

        $this->actingAs($owner)->get('/admin/soak')->assertOk()
            ->assertSee('Dark Brown · 400 g')->assertSee('Start all')->assertSee('Maroon · 200 g')
            ->assertDontSee('Unpaid')->assertSee('1 online order is waiting for payment');

        $this->actingAs($owner)->post('/admin/soak/start', ['group' => $at->format('Y-m-d H:i').'|Dark Brown'])
            ->assertSessionHas('status', 'Soaking started for 2 boxes of Dark Brown.');
        $this->assertSame(OrderStatus::Soaking, $one->fresh()->status);
        $this->assertSame(OrderStatus::Soaking, $two->fresh()->status);
        $this->assertSame(OrderStatus::New, $other->fresh()->status);
        $this->assertSame(OrderStatus::New, $unpaid->fresh()->status);

        $this->actingAs($owner)->post('/admin/soak/start', ['group' => $at->format('Y-m-d H:i').'|Dark Brown'])
            ->assertSessionHas('error');
    }

    public function test_store_staff_start_all_only_starts_their_store(): void
    {
        $staff = $this->storeAdmin('siva-saloon');
        $at = now()->addHours(2)->startOfHour();
        $mine = $this->order(['soak_start' => $at]);
        $theirs = $this->order(['soak_start' => $at, 'store_id' => 'ramesh-store']);

        $this->actingAs($staff)->post('/admin/soak/start', ['group' => $at->format('Y-m-d H:i').'|Dark Brown'])
            ->assertSessionHas('status', 'Soaking started for 1 box of Dark Brown.');
        $this->assertSame(OrderStatus::Soaking, $mine->fresh()->status);
        $this->assertSame(OrderStatus::New, $theirs->fresh()->status);
    }

    public function test_payments_totals_and_csv(): void
    {
        $owner = $this->owner();
        $this->order(['payment_status' => PaymentStatus::Paid, 'total' => 349]);
        $this->order(['payment_method' => PaymentMethod::Online, 'payment_status' => PaymentStatus::Paid, 'total' => 549]);
        $this->order(['total' => 199, 'customer_name' => '=HYPERLINK("x")']);
        $this->order(['total' => 100, 'created_at' => now()->subDays(10)]);

        $this->actingAs($owner)->get('/admin/payments')->assertOk()
            ->assertSeeInOrder(['Collected', '₹898', '3 orders', 'At counter', '₹349', 'Online', '₹549', 'Still due', '₹199'])
            ->assertSee('Razorpay')->assertSee('RAZORPAY_KEY_ID');
        $this->actingAs($owner)->get('/admin/payments?range=31')->assertSee('4 orders');

        $csv = $this->actingAs($owner)->get('/admin/payments/export?range=7');
        $csv->assertOk()->assertHeader('Content-Type', 'text/csv; charset=utf-8');
        $this->assertStringContainsString('attachment; filename="hennabox-orders-all-', $csv->headers->get('Content-Disposition'));
        $lines = explode("\n", trim($csv->getContent()));
        $this->assertSame('Ref,Ordered,Name,Phone,For,Shade,Box,Store,Soak hours,Soak start,Ready,Collect by,Status,Payment,Payment status,Total', $lines[0]);
        $this->assertCount(4, $lines); // header + 3 orders in the last 7 days
        $this->assertStringContainsString('"\'=HYPERLINK(""x"")"', $csv->getContent()); // formula made harmless
        $this->assertStringContainsString(',Siva Saloon Shop,', $csv->getContent());
    }
}
