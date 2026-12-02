<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Sums and groupings for the admin pages. Same rules as the old app (src/lib/admin-data.ts). */
class AdminReports
{
    public const HISTORY_DAYS = 31;

    /** Orders placed in the last 31 days, plus every order still in progress, newest first. */
    public static function recent(Builder $orders): Collection
    {
        $since = now()->startOfDay()->subDays(self::HISTORY_DAYS);

        return $orders->with('store')
            ->where(fn (Builder $q) => $q->where('created_at', '>=', $since)->orWhereIn('status', ['new', 'soaking', 'ready']))
            ->latest()
            ->limit(1000)
            ->get();
    }

    /**
     * Money for orders placed in [from, to).
     *
     * @return array{paid: int, paidCounter: int, paidOnline: int, due: int, refundDue: int, count: int}
     */
    public static function money(iterable $orders, CarbonInterface $from, CarbonInterface $to): array
    {
        $m = ['paid' => 0, 'paidCounter' => 0, 'paidOnline' => 0, 'due' => 0, 'refundDue' => 0, 'count' => 0];
        foreach ($orders as $o) {
            if ($o->created_at->lt($from) || $o->created_at->gte($to)) {
                continue;
            }
            $m['count']++;
            if ($o->payment_status === PaymentStatus::Paid) {
                $m['paid'] += $o->total;
                $m[$o->payment_method === PaymentMethod::Online ? 'paidOnline' : 'paidCounter'] += $o->total;
            } elseif ($o->payment_status === PaymentStatus::Due) {
                $m['due'] += $o->total;
            } elseif ($o->payment_status === PaymentStatus::RefundDue) {
                $m['refundDue'] += $o->total;
            }
        }

        return $m;
    }

    /**
     * New orders ready to soak, grouped by start time and shade, earliest first.
     * Unpaid online orders are left out until they are paid.
     *
     * @return Collection<int, array{key: string, at: CarbonInterface, shade: string, grams: int, orders: Collection}>
     */
    public static function soakGroups(iterable $orders): Collection
    {
        return collect($orders)
            ->filter(fn (Order $o) => $o->status === OrderStatus::New && ! $o->awaitingPayment())
            ->groupBy(fn (Order $o) => self::groupKey($o))
            ->map(fn (Collection $g, string $key) => [
                'key' => $key,
                'at' => $g->first()->soak_start,
                'shade' => $g->first()->shade_id,
                'grams' => (int) $g->sum('grams'),
                'orders' => $g->values(),
            ])
            ->sortBy([fn ($a, $b) => $a['at'] <=> $b['at'], fn ($a, $b) => strcmp($a['shade'], $b['shade'])])
            ->values();
    }

    public static function groupKey(Order $o): string
    {
        return $o->soak_start->format('Y-m-d H:i').'|'.$o->shade_id;
    }

    /** "Today, 7:00 PM", "Tomorrow, 6:30 AM", "Sat 6 Dec, 9:00 AM" */
    public static function when(CarbonInterface $t): string
    {
        $day = $t->isToday() ? 'Today' : ($t->isTomorrow() ? 'Tomorrow' : $t->format('D j M'));

        return $day.', '.$t->format('g:i A');
    }

    /** @return array{text: string, tone: string} */
    public static function paymentBadge(Order $o): array
    {
        $online = $o->payment_method === PaymentMethod::Online;

        return match ($o->payment_status) {
            PaymentStatus::Paid => ['text' => $online ? 'Paid online' : 'Paid at counter', 'tone' => 'ok'],
            PaymentStatus::Due => ['text' => $online ? 'Awaiting online payment' : 'Due at counter', 'tone' => 'warn'],
            PaymentStatus::RefundDue => ['text' => 'Refund due', 'tone' => 'bad'],
            PaymentStatus::Refunded => ['text' => 'Refunded', 'tone' => 'muted'],
            PaymentStatus::Void => ['text' => 'No payment', 'tone' => 'muted'],
        };
    }

    /** Spreadsheet of orders, same columns as the old download. */
    public static function csv(iterable $orders, callable $storeName): string
    {
        $head = ['Ref', 'Ordered', 'Name', 'Phone', 'For', 'Shade', 'Box', 'Store', 'Soak hours', 'Soak start', 'Ready', 'Collect by', 'Status', 'Payment', 'Payment status', 'Total'];
        $esc = function ($v): string {
            $s = (string) $v;
            // Stop spreadsheet formulas in customer-typed text (=, +, -, @).
            if ($s !== '' && in_array($s[0], ['=', '+', '-', '@'], true) && ! is_numeric($s)) {
                $s = "'".$s;
            }

            return preg_match('/[",\n]/', $s) ? '"'.str_replace('"', '""', $s).'"' : $s;
        };
        $lines = [implode(',', $head)];
        foreach ($orders as $o) {
            $lines[] = implode(',', array_map($esc, [
                $o->ref, $o->created_at->format('Y-m-d H:i'), $o->customer_name, $o->phone, $o->who->value,
                $o->shade_id, $o->size_id, $storeName($o->store_id), $o->soak_hours,
                $o->soak_start->format('Y-m-d H:i'), $o->pickup_at->format('Y-m-d H:i'), $o->use_by->format('Y-m-d H:i'),
                $o->status->value, $o->payment_method->value, $o->payment_status->value, $o->total,
            ]));
        }

        return implode("\n", $lines)."\n";
    }
}
