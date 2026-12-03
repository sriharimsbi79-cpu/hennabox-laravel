<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\Who;
use App\Exceptions\ActionRefused;
use App\Models\BoxSize;
use App\Models\Order;
use App\Services\OrderPlacer;
use App\Services\Pricing;
use App\Services\SoakSchedule;
use App\Support\Catalog;
use App\Support\Phone;
use App\Support\RecentOrders;
use App\Support\TrackingText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The order page: shade → box → store and soak time → details and payment.
 *
 * As in the old app, placing an order needs a Google sign-in. A guest's
 * choices are kept in the session while they sign in, and the page opens
 * again at the last step with everything filled in.
 */
class OrderController extends Controller
{
    public const DRAFT = 'order_draft';

    /** Form errors → the step that shows that field. */
    public const ERROR_STEP = ['shade' => 1, 'who' => 1, 'size' => 2, 'apply_service' => 2, 'store' => 3, 'soak_hours' => 3, 'name' => 4, 'phone' => 4, 'payment' => 4, 'coupon' => 4, 'submit' => 4];

    public function create(Request $request): View
    {
        $user = $request->user();
        $profile = $user?->profile;
        $draft = $request->session()->pull(self::DRAFT);
        $last = $user ? Order::query()->where('customer_id', $user->id)->latest()->first() : null;

        $shades = Catalog::shades();
        $sizes = Catalog::sizes();
        $stores = Catalog::stores();
        $pick = fn (string $key, array $list, string $idKey, $fallback) => collect($list)->contains($idKey, $v = $request->query($key)) ? $v : $fallback;

        $values = [
            'who' => $profile?->gender?->value ?? 'Ladies',
            'shade' => $pick('shade', $shades, 'id', null),
            'size' => $pick('size', $sizes, 'id', collect($sizes)->contains('id', 'Medium') ? 'Medium' : ($sizes[0]['id'] ?? null)),
            'store' => $pick('store', $stores, 'slug', collect($stores)->contains('slug', $last?->store_id) ? $last->store_id : null),
            'soak_hours' => 6,
            'apply_service' => false,
            'payment' => 'counter',
            'coupon' => '',
            'name' => $profile?->full_name ?? $user?->name ?? '',
            'phone' => $profile?->phone ?? RecentOrders::get($request)['phone'] ?? '',
        ];
        if (is_array($draft)) {
            $values = array_intersect_key($draft, $values) + $values;
        }

        // Which step opens: the first step with an error; else the last step when back
        // from signing in; "Order again" opens soak time; a shade picked on the home page
        // opens the box step; otherwise step 1.
        $errorKeys = $request->session()->get('errors')?->getBag('default')->keys() ?? [];
        $step = match (true) {
            $errorKeys !== [] => min(array_map(fn ($k) => self::ERROR_STEP[$k] ?? 4, $errorKeys)),
            is_array($draft) => 4,
            (bool) $request->query('again') => 3,
            $values['shade'] !== null && $request->has('shade') => 2,
            default => 1,
        };

        $now = now();

        return view('order.create', [
            'shades' => $shades,
            'sizes' => $sizes,
            'stores' => $stores,
            'schedules' => collect(SoakSchedule::all($now))->map(fn ($s) => TrackingText::when($s['pickup_at']))->all(),
            'values' => array_merge($values, array_filter($request->old() ?: [], fn ($k) => array_key_exists($k, $values), ARRAY_FILTER_USE_KEY)),
            'step' => $step,
            'fromDraft' => is_array($draft),
            'onlineOn' => $this->onlineOn(),
            'signedIn' => (bool) $user,
            'again' => (bool) $request->query('again'),
        ]);
    }

    public function store(Request $request, OrderPlacer $placer): RedirectResponse
    {
        $input = $this->validated($request);

        // Not signed in: keep the choices, sign in with Google, come back to the last step.
        if (! $request->user()) {
            $request->session()->put(self::DRAFT, $input);
            redirect()->setIntendedUrl(route('order'));

            return redirect()->route('google.redirect');
        }

        try {
            $order = $placer->place($request->user(), $input);
        } catch (ActionRefused $e) {
            $field = str_contains($e->getMessage(), 'coupon') ? 'coupon' : 'submit';

            return back()->withInput()->withErrors([$field => $e->getMessage()]);
        }

        RecentOrders::remember($request, $order->ref, $order->phone);

        return redirect()->route('order.ticket', $order->ref);
    }

    /** "Apply" next to the coupon box: checks the code against the current box and service. */
    public function coupon(Request $request): JsonResponse
    {
        $size = BoxSize::query()->whereKey((string) $request->input('size'))->where('active', true)->first();
        if (! $size) {
            return response()->json(['valid' => false, 'discount' => 0, 'message' => 'Choose a box size first.']);
        }
        $fee = $request->boolean('apply_service') ? (int) config('hennabox.service_fee') : 0;
        $check = Pricing::checkCoupon((string) $request->input('code'), $size->price + $fee);

        return response()->json(['valid' => $check['valid'], 'discount' => $check['discount'], 'message' => $check['message'], 'code' => $check['code']]);
    }

    /** The order ticket, for the customer who placed it. */
    public function ticket(Request $request, string $ref): View
    {
        $order = Order::query()->with('store')->where('ref', strtoupper($ref))->where('customer_id', $request->user()->id)->firstOrFail();

        return view('order.ticket', ['order' => $order, 'rows' => self::ticketRows($order), 'text' => self::ticketText($order)]);
    }

    /** @return array<int, array{0: string, 1: string}> */
    public static function ticketRows(Order $o): array
    {
        $when = fn ($t) => TrackingText::when($t);
        $rows = [
            ['Ordered on', $when($o->created_at)],
            ['For', $o->who->value],
            ['Name', $o->customer_name],
            ['Phone', Phone::pretty($o->phone)],
            ['Shade', $o->shade_id],
            ['Box', $o->size_id.' · '.$o->grams.' g'],
            ['Service', $o->apply_service ? 'In-store application (+'.Catalog::rupees($o->service_fee).')' : 'Takeaway box only'],
        ];
        if ($o->coupon_code) {
            $rows[] = ['Coupon', "{$o->coupon_code} (-₹{$o->discount})"];
        }

        return [
            ...$rows,
            ['Store', "{$o->store->name} — {$o->store->address}, {$o->store->town} {$o->store->pincode}"],
            ['Soak time', "{$o->soak_hours} hours"],
            ['Soak starts', $when($o->soak_start)],
            ['Ready for pickup', $when($o->pickup_at)],
            ['Collect by', $when($o->use_by)],
            ['Payment', $o->payment_method === PaymentMethod::Online ? 'Pay online (Razorpay)' : 'Pay at counter'],
            ['Total', Catalog::rupees($o->total)],
        ];
    }

    /** The text sent on WhatsApp and copied, same as the old app. */
    public static function ticketText(Order $o): string
    {
        return "Henna Box takeaway order {$o->ref}\n".collect(self::ticketRows($o))->map(fn ($r) => "{$r[0]}: {$r[1]}")->implode("\n");
    }

    private function onlineOn(): bool
    {
        return filled(config('services.razorpay.key_id')) && filled(config('services.razorpay.key_secret'));
    }

    private function validated(Request $request): array
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'coupon' => strtoupper(trim((string) $request->input('coupon'))) ?: null,
        ]);
        $data = $request->validate([
            'who' => ['required', Rule::enum(Who::class)],
            'shade' => ['required', 'string', 'max:60'],
            'size' => ['required', 'string', 'max:30'],
            'apply_service' => ['nullable', 'boolean'],
            'store' => ['required', 'string', 'max:60'],
            'soak_hours' => ['required', 'integer', Rule::in(config('hennabox.soak_choices'))],
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'phone' => ['required', 'string', 'max:20'],
            'payment' => ['required', Rule::in(['counter', 'online'])],
            'coupon' => ['nullable', 'string', 'max:40'],
        ], [
            'shade.required' => 'Choose a hair colour shade.',
            'store.required' => 'Choose a pickup store.',
            'name.*' => 'Please enter your name.',
            'phone.*' => 'Enter a valid 10-digit mobile number.',
            'soak_hours.*' => 'Choose a soak time.',
            'payment.*' => 'Choose how to pay.',
        ]);

        $phone = Phone::clean($data['phone']);
        $errors = [];
        if ($phone === null) {
            $errors['phone'] = 'Enter a valid 10-digit mobile number.';
        }
        if ($data['payment'] === 'online' && ! $this->onlineOn()) {
            $errors['payment'] = 'Online payment is not available yet. Please choose Pay at counter.';
        }
        if ($errors) {
            throw \Illuminate\Validation\ValidationException::withMessages($errors);
        }

        return [
            'name' => $data['name'],
            'phone' => $phone,
            'who' => $data['who'],
            'shade' => $data['shade'],
            'size' => $data['size'],
            'store' => $data['store'],
            'soak_hours' => (int) $data['soak_hours'],
            'payment' => $data['payment'],
            'apply_service' => (bool) ($data['apply_service'] ?? false),
            'coupon' => $data['coupon'] ?? null,
        ];
    }
}
