@extends('layouts.app')

@section('content')
    <div class="pt-28 pb-24 max-w-4xl mx-auto px-4 sm:px-6">
        <!-- Header -->
        <div class="mb-10 space-y-2">
            <a href="/pricing" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground hover:text-foreground transition-colors mb-3">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>{{ __('Pricing') }}</span>
            </a>
            <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-foreground">
                Select Payment Method
            </h1>
            <p class="text-sm text-muted-foreground">
                Complete your order summary details and choose your preferred checkout channel.
            </p>
        </div>

        @if (session()->has('error'))
            <div class="mb-6 p-3.5 rounded-md border border-destructive/40 bg-destructive/10 text-destructive text-xs font-medium">
                <i class="fas fa-exclamation-circle mr-1.5"></i> {{ session('error') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left: Order Summary -->
            <div class="lg:col-span-5 rounded-lg border border-border bg-card p-6 space-y-5">
                <h3 class="text-sm font-semibold text-foreground">Order Summary</h3>

                <div class="space-y-4">
                    <div>
                        <p class="text-xs text-muted-foreground">Product Name</p>
                        <p class="text-sm font-semibold text-foreground mt-0.5">Subscription: {{ $plan->name }}</p>
                    </div>

                    <div class="space-y-2 pt-2 border-t border-border">
                        <p class="text-xs font-medium text-muted-foreground">Subscription Limits</p>
                        <div class="space-y-1.5 text-xs">
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Max whitelist IPs</span>
                                <span class="font-mono font-medium text-foreground">{{ $plan->max_whitelist_ips }} IP</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Rate Limit</span>
                                <span class="font-mono font-medium text-foreground">{{ number_format($plan->limit_per_minute) }} / min</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Daily Quota</span>
                                <span class="font-mono font-medium text-foreground">{{ number_format($plan->limit_per_day) }} / day</span>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2 pt-3 border-t border-border text-xs">
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Subtotal</span>
                            <span class="font-mono text-foreground">Rp {{ number_format($amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Gateway Fee (0.71%)</span>
                            <span class="font-mono text-foreground">Rp {{ number_format($fee, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-baseline pt-3 border-t border-border">
                            <span class="font-semibold text-foreground text-sm">Total</span>
                            <span class="text-lg font-semibold font-mono tabular-nums text-foreground">Rp {{ number_format($finalAmount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Billing Details -->
            <div class="lg:col-span-7 rounded-lg border border-border bg-card p-6 space-y-5">
                <h3 class="text-sm font-semibold text-foreground">Billing Details</h3>

                <form action="{{ route('dashboard.pay.process', $plan->id) }}" method="POST" class="space-y-5">
                    @csrf

                    <div class="space-y-2">
                        <label class="text-sm font-medium text-foreground block">Choose Payment Method</label>
                        <label class="relative flex items-center justify-between p-4 rounded-md border border-foreground/30 bg-muted/30 cursor-pointer hover:bg-muted/50 transition-colors">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="payment_method" value="qris" checked
                                    class="w-4 h-4 accent-zinc-900 dark:accent-zinc-100 cursor-pointer">
                                <div>
                                    <p class="text-sm font-medium text-foreground">QRIS</p>
                                    <p class="text-xs text-muted-foreground mt-0.5">Pay instantly with any e-wallet or mobile banking app.</p>
                                </div>
                            </div>
                            <span class="text-[11px] font-mono font-medium px-2 py-0.5 rounded border border-border bg-background text-foreground">QRIS</span>
                        </label>
                    </div>

                    <div class="space-y-4">
                        <div class="space-y-1.5">
                            <label for="email" class="text-sm font-medium text-foreground block">Email Address</label>
                            <input type="email" id="email" name="email" value="{{ $user->email }}"
                                class="ui-input bg-muted/50 text-muted-foreground cursor-not-allowed"
                                readonly>
                        </div>

                        <div class="space-y-1.5">
                            <label for="phone" class="text-sm font-medium text-foreground block">Phone Number (WhatsApp)</label>
                            <input type="text" id="phone" name="phone" value="{{ $user->phone }}"
                                class="ui-input font-mono bg-muted/50 text-muted-foreground cursor-not-allowed"
                                readonly>
                            <p class="text-xs text-muted-foreground">Automatically linked from your profile account.</p>
                        </div>
                    </div>

                    <button type="submit"
                        class="w-full h-10 px-4 rounded-md bg-primary text-primary-foreground hover:opacity-90 font-medium text-sm transition-opacity cursor-pointer">
                        Proceed to Payment
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
