@use('App\Support\Catalog')
@php
    $lab = 'mb-2.5 block text-xs font-medium uppercase tracking-[0.2em] text-accent';
    $tile = 'cursor-pointer rounded-xl border border-border bg-secondary px-3.5 py-3 transition has-[:checked]:border-accent has-[:checked]:ring-1 has-[:checked]:ring-accent has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-40 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-accent';
    $btn = 'inline-flex items-center justify-center gap-2 rounded-full px-7 py-4 text-sm font-semibold uppercase tracking-[0.12em] transition';
    $input = 'w-full rounded-xl border bg-secondary px-4 py-3.5 text-base outline-none placeholder:text-muted-foreground/70 focus:ring-2 focus:ring-accent';
    $fee = (int) config('hennabox.service_fee');
    $soak = config('hennabox.soak_choices');
    $cfg = [
        'step' => $step,
        'values' => $values,
        'errors' => collect($errors->getMessages())->map(fn ($m) => $m[0])->all(),
        'sizes' => collect($sizes)->mapWithKeys(fn ($s) => [$s['id'] => ['price' => $s['price'], 'grams' => $s['grams']]])->all(),
        'stores' => collect($stores)->mapWithKeys(fn ($s) => [$s['slug'] => ['address' => $s['address'], 'town' => $s['town'], 'pincode' => $s['pincode']]])->all(),
        'fee' => $fee,
        'onlineOn' => $onlineOn,
        'couponUrl' => route('order.coupon'),
        'csrf' => csrf_token(),
    ];
@endphp

<x-layouts.site title="Order a box · Henna Box"
                :description="'Order a fresh henna hair colour box in '.count($shades).' shades, choose your soak time and pick it up from your nearest store, '.Catalog::hourLabel(config('hennabox.store_open')).' to '.Catalog::hourLabel(config('hennabox.store_close')).'.'"
                whatsapp-desktop-only>
    <section id="order" class="grid scroll-mt-2 gap-10 pb-24 pt-6 lg:grid-cols-[minmax(0,.7fr)_minmax(0,1.3fr)] lg:gap-14">
        <div class="lg:sticky lg:top-8 lg:self-start">
            <p class="flex items-center gap-3 text-xs uppercase tracking-[0.22em] text-accent">
                <span class="h-px w-9 bg-primary"></span> Place your order
            </p>
            <h1 class="mt-4 font-display text-4xl leading-tight md:text-5xl">Order your fresh henna box</h1>
            <p class="mt-4 text-muted-foreground">Fill in your details, choose your shade, box size, store and soak time. We work out your pickup time.</p>
        </div>

        <div class="relative min-w-0 rounded-3xl border border-border bg-card p-5 md:p-9">
            <div class="pointer-events-none absolute inset-[7px] rounded-[18px] border border-primary/30"></div>

            <form method="POST" action="{{ route('order.store') }}" novalidate class="relative space-y-7"
                  x-data="orderForm(@js($cfg))" @submit="submit($event)">
                @csrf
                <input type="hidden" name="coupon" :value="coupon">
                <input type="hidden" name="apply_service" :value="service ? 1 : 0">

                <div x-ref="top" class="scroll-mt-4">
                    <p class="text-xs font-medium uppercase tracking-[0.2em] text-muted-foreground">Step <span x-text="step">{{ $step }}</span> of 4</p>
                    <ol class="mt-3 grid grid-cols-4 gap-1.5" aria-label="Order steps">
                        <template x-for="(label, i) in steps" :key="label">
                            <li class="min-w-0">
                                <button type="button" :disabled="!(i + 1 <= reached && i + 1 !== step)" @click="go(i + 1)"
                                        :aria-current="i + 1 === step ? 'step' : null" class="group block w-full text-left disabled:cursor-default">
                                    <span class="block h-1.5 rounded-full transition" :class="i + 1 <= step ? 'bg-accent' : 'bg-secondary'"></span>
                                    <span class="mt-1.5 block truncate text-[11px] font-medium sm:text-xs"
                                          :class="i + 1 === step ? 'text-accent' : (i + 1 < step ? 'text-foreground' : 'text-muted-foreground')" x-text="label"></span>
                                </button>
                            </li>
                        </template>
                    </ol>
                </div>

                @if ($fromDraft)
                    <p role="status" class="rounded-xl bg-leaf/15 px-4 py-3 text-sm text-leaf-deep">You are signed in. Check your details and place your order.</p>
                @endif

                {{-- Step 1: who and shade --}}
                <div x-show="step === 1" @if ($step !== 1) x-cloak @endif class="space-y-7">
                    <h2 class="font-display text-2xl leading-tight md:text-3xl">Who is it for, and which shade?</h2>
                    <fieldset class="min-w-0">
                        <legend class="{{ $lab }}">Hair colour for</legend>
                        <div class="grid grid-cols-2 gap-2 rounded-2xl border border-border bg-secondary p-1.5">
                            @foreach (['Ladies', 'Gents'] as $w)
                                <label class="cursor-pointer rounded-xl py-3 text-center font-medium has-[:checked]:bg-primary has-[:checked]:text-primary-foreground">
                                    <input class="sr-only" type="radio" name="who" value="{{ $w }}" x-model="who"> {{ $w }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <fieldset id="w-shade" class="min-w-0">
                        <legend class="{{ $lab }}">Hair colour shade (choose or change)</legend>
                        <div class="grid grid-cols-1 gap-2.5 min-[420px]:grid-cols-2 xl:grid-cols-3">
                            @foreach ($shades as $c)
                                <label class="{{ $tile }} flex items-center gap-3">
                                    <input class="sr-only" type="radio" name="shade" value="{{ $c['id'] }}" x-model="shade" @change="delete errors.shade">
                                    {{-- Swatch colour is the shade's own data. --}}
                                    <span class="size-8 flex-none rounded-full shadow-md" style="background: {{ $c['hex'] }}"></span>
                                    <span>
                                        <b class="block text-[15px] font-medium leading-tight">{{ $c['id'] }}</b>
                                        <small class="text-xs text-muted-foreground">{{ $c['note'] }}</small>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <p x-show="errors.shade" x-text="errors.shade" class="mt-2 text-sm text-destructive" role="alert"></p>
                    </fieldset>
                </div>

                {{-- Step 2: box and service --}}
                <div x-show="step === 2" @if ($step !== 2) x-cloak @endif class="space-y-7">
                    <h2 class="font-display text-2xl leading-tight md:text-3xl">Choose your box</h2>
                    <fieldset class="min-w-0">
                        <legend class="{{ $lab }}">Box size</legend>
                        <div class="grid gap-2.5 sm:grid-cols-3">
                            @foreach ($sizes as $s)
                                <label class="{{ $tile }} flex flex-col gap-1">
                                    <input class="sr-only" type="radio" name="size" value="{{ $s['id'] }}" x-model="size" @change="priceChanged()">
                                    <span class="flex items-center justify-between gap-2">
                                        <span class="flex items-center gap-2">
                                            <b class="font-display text-xl font-normal">{{ $s['id'] }}</b>
                                            <span class="inline-flex items-center rounded-full bg-accent/15 px-2.5 py-0.5 text-xs font-semibold text-accent">{{ $s['grams'] }} g</span>
                                        </span>
                                        <span class="font-semibold text-accent">{{ Catalog::rupees($s['price']) }}</span>
                                    </span>
                                    <span class="text-sm leading-snug text-muted-foreground">{{ $s['desc'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <fieldset class="min-w-0">
                        <legend class="{{ $lab }}">Service option</legend>
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <label class="{{ $tile }}">
                                <input type="radio" name="service_type" value="0" class="sr-only" :checked="!service" @change="service = false; priceChanged()">
                                <span class="flex items-center justify-between gap-3">
                                    <span>
                                        <span class="block font-semibold">Takeaway Box Only</span>
                                        <span class="block text-xs text-muted-foreground">Pick up and apply at home</span>
                                    </span>
                                    <span class="text-sm font-semibold text-accent">₹0</span>
                                </span>
                            </label>
                            <label class="{{ $tile }}">
                                <input type="radio" name="service_type" value="1" class="sr-only" :checked="service" @change="service = true; priceChanged()">
                                <span class="flex items-center justify-between gap-3">
                                    <span>
                                        <span class="block font-semibold">In-Store Application</span>
                                        <span class="block text-xs text-muted-foreground">Our staff will apply paste at store</span>
                                    </span>
                                    <span class="text-sm font-semibold text-accent">+{{ Catalog::rupees($fee) }}</span>
                                </span>
                            </label>
                        </div>
                    </fieldset>
                </div>

                {{-- Step 3: store and soak time --}}
                <div x-show="step === 3" @if ($step !== 3) x-cloak @endif class="space-y-7">
                    <h2 class="font-display text-2xl leading-tight md:text-3xl">Pickup store and soak time</h2>
                    <div id="w-store">
                        <label for="f-store" class="{{ $lab }}">Pickup store</label>
                        <select id="f-store" name="store" x-model="store" @change="delete errors.store"
                                class="{{ $input }}" :class="errors.store ? 'border-destructive' : 'border-border'">
                            <option value="">Select a store</option>
                            @foreach ($stores as $st)
                                <option value="{{ $st['slug'] }}">{{ $st['name'] }}</option>
                            @endforeach
                        </select>
                        <template x-if="storeInfo">
                            <div class="mt-2.5 grid grid-cols-[minmax(0,1fr)_auto] gap-3 rounded-xl border border-dashed border-border px-4 py-3 text-sm">
                                <span class="flex min-w-0 items-start gap-2">
                                    <x-icon name="map-pin" class="mt-0.5 size-4 flex-none text-accent" />
                                    <span>
                                        <span class="block text-xs uppercase tracking-wider text-muted-foreground">Address</span>
                                        <span x-text="storeInfo.address + ', ' + storeInfo.town"></span>
                                    </span>
                                </span>
                                <span class="text-right">
                                    <span class="block text-xs uppercase tracking-wider text-muted-foreground">Pincode</span>
                                    <b class="font-medium" x-text="storeInfo.pincode"></b>
                                </span>
                            </div>
                        </template>
                        <p x-show="errors.store" x-text="errors.store" class="mt-2 text-sm text-destructive" role="alert"></p>
                    </div>

                    @if ($again)
                        <p x-data="{ open: true }" x-show="open" class="flex items-center justify-between rounded-xl border border-accent/40 bg-accent/10 px-4 py-2.5 text-xs text-accent">
                            <span>Please choose your soak time. You can also change your henna shade above!</span>
                            <button type="button" @click="open = false" aria-label="Close message" class="ml-2 font-bold text-accent/70 hover:text-accent">✕</button>
                        </p>
                    @endif

                    <fieldset id="w-soak" class="min-w-0">
                        <legend class="{{ $lab }}">Soak time</legend>
                        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                            @foreach ($soak as $h)
                                <label class="{{ $tile }} flex flex-col gap-1">
                                    <input class="sr-only" type="radio" name="soak_hours" value="{{ $h }}" x-model.number="soak">
                                    <b class="font-display text-xl font-normal">{{ $h }} hours</b>
                                    <span class="text-xs uppercase tracking-wider text-muted-foreground">Ready</span>
                                    <span class="text-sm leading-snug">{{ $schedules[$h] }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-2.5 text-xs text-muted-foreground">
                            Fresh henna is soaked for {{ $soak[0] }} to {{ config('hennabox.max_soak_hours') }} hours for the best colour.
                            Store hours {{ Catalog::hourLabel(config('hennabox.store_open')) }} – {{ Catalog::hourLabel(config('hennabox.store_close')) }}.
                            Please collect your box before the “Collect by” time.
                        </p>
                    </fieldset>
                </div>

                {{-- Step 4: details and payment --}}
                <div x-show="step === 4" @if ($step !== 4) x-cloak @endif class="space-y-7">
                    <h2 class="font-display text-2xl leading-tight md:text-3xl">Your details and payment</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div id="w-name">
                            <label for="f-name" class="{{ $lab }}">Your name</label>
                            <input id="f-name" name="name" type="text" autocomplete="name" maxlength="60" placeholder="Full name" x-model="name"
                                   class="{{ $input }}" :class="errors.name ? 'border-destructive' : 'border-border'">
                            <p x-show="errors.name" x-text="errors.name" class="mt-2 text-sm text-destructive"></p>
                        </div>
                        <div id="w-phone">
                            <label for="f-phone" class="{{ $lab }}">Phone number</label>
                            <input id="f-phone" name="phone" type="tel" inputmode="numeric" autocomplete="tel" maxlength="16" placeholder="10-digit mobile number" x-model="phone"
                                   class="{{ $input }}" :class="errors.phone ? 'border-destructive' : 'border-border'">
                            <p x-show="errors.phone" x-text="errors.phone" class="mt-2 text-sm text-destructive"></p>
                        </div>
                    </div>

                    <fieldset id="w-payment" class="min-w-0">
                        <legend class="{{ $lab }}">Payment</legend>
                        <div class="grid gap-2.5 sm:grid-cols-2">
                            @foreach ([['counter', 'Pay at counter', 'Pay cash or UPI when you collect your box'], ['online', 'Pay online', 'UPI, cards or netbanking, secured by Razorpay']] as [$id, $label, $desc])
                                @php $off = $id === 'online' && ! $onlineOn; @endphp
                                <label class="{{ $tile }} flex flex-col gap-1">
                                    <input class="sr-only" type="radio" name="payment" value="{{ $id }}" x-model="payment" @disabled($off)>
                                    <span class="flex items-center justify-between gap-2">
                                        <b class="font-display text-xl font-normal">{{ $label }}</b>
                                        @if ($off)
                                            <span class="rounded-full bg-secondary px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-accent">Coming soon</span>
                                        @endif
                                    </span>
                                    <span class="text-sm leading-snug text-muted-foreground">{{ $desc }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p x-show="errors.payment" x-text="errors.payment" class="mt-2 text-sm text-destructive"></p>
                    </fieldset>

                    <div class="min-w-0">
                        <span class="{{ $lab }}">Coupon code</span>
                        <div x-show="coupon" class="flex items-center justify-between rounded-xl border border-border bg-secondary/60 px-4 py-2.5 text-sm">
                            <span><span class="font-semibold text-accent" x-text="coupon"></span> <span class="ml-2 text-xs text-muted-foreground" x-text="'(-₹' + discount + ')'"></span></span>
                            <button type="button" @click="removeCoupon()" class="text-xs font-semibold text-destructive hover:underline">Remove</button>
                        </div>
                        <div x-show="!coupon" class="flex gap-2">
                            <input type="text" placeholder="e.g. WELCOME50" aria-label="Coupon code" x-model="couponInput" @input="couponInput = couponInput.toUpperCase()"
                                   @keydown.enter.prevent="applyCoupon()"
                                   class="min-w-0 flex-1 rounded-xl border border-border bg-secondary px-3.5 py-2.5 text-sm uppercase placeholder:text-muted-foreground/60 focus:outline-none focus:ring-1 focus:ring-accent">
                            <button type="button" :disabled="checking || !couponInput.trim()" @click="applyCoupon()"
                                    class="rounded-xl border border-accent bg-accent/10 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-accent transition hover:bg-accent hover:text-accent-foreground disabled:opacity-40"
                                    x-text="checking ? 'Checking…' : 'Apply'">Apply</button>
                        </div>
                        <p x-show="couponMsg || errors.coupon" role="status" class="mt-1.5 text-xs"
                           :class="couponOk ? 'text-leaf-deep' : 'text-destructive'" x-text="couponMsg || errors.coupon"></p>
                        <p class="mt-2 text-sm text-muted-foreground">
                            Box <span x-text="money(price)"></span> + service <span x-text="money(fee)"></span> − coupon <span x-text="money(discount)"></span> =
                            <b class="text-foreground" x-text="money(total)"></b>
                        </p>
                    </div>
                </div>

                {{-- Buttons --}}
                <div x-show="step < 4" @if ($step === 4) x-cloak @endif class="flex gap-3 pt-1">
                    <button type="button" x-show="step > 1" @click="show(step - 1)" class="{{ $btn }} border border-border bg-card text-foreground hover:border-accent hover:text-accent">Back</button>
                    <button type="submit" class="{{ $btn }} flex-1 bg-primary text-primary-foreground hover:brightness-105">Next</button>
                </div>
                <div x-show="step === 4" @if ($step !== 4) x-cloak @endif class="space-y-4">
                    <button type="button" @click="show(3)" class="text-sm font-semibold text-accent hover:underline">← Back</button>
                    @error('submit')
                        <p role="alert" class="rounded-xl bg-destructive/10 px-4 py-3 text-sm text-destructive">{{ $message }}</p>
                    @enderror
                    <button type="submit" :disabled="busy" class="{{ $btn }} w-full bg-primary text-primary-foreground hover:brightness-105 disabled:opacity-60">
                        <span x-text="busy ? '{{ $signedIn ? 'Placing order…' : 'Signing in…' }}' : '{{ $signedIn ? 'Place order' : 'Sign in with Google to order' }} · ' + money(total)">
                            {{ $signedIn ? 'Place order' : 'Sign in with Google to order' }}
                        </span>
                    </button>
                    @unless ($signedIn)
                        <p class="text-center text-sm text-muted-foreground">Sign in with your Google account to place your order. Your choices are kept.</p>
                    @endunless
                    <p x-show="{{ $signedIn ? 'true' : 'false' }} && payment === 'online'" x-cloak class="text-center text-sm text-muted-foreground">You will be taken to a secure Razorpay page to pay.</p>
                </div>
            </form>
        </div>
    </section>
</x-layouts.site>
