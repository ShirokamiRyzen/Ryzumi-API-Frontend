@extends('layouts.app')

@section('content')
    <div class="pt-32 pb-24 max-w-5xl mx-auto px-4 sm:px-6">
        <!-- Header -->
        <div class="text-center max-w-2xl mx-auto mb-12 space-y-3">
            <h1 class="text-3xl md:text-4xl font-extrabold text-slate-800 dark:text-white font-cute tracking-tight">
                Select <span class="text-transparent bg-clip-text bg-gradient-to-r from-pink-500 to-rose-500">Payment
                    Method</span>
            </h1>
            <p class="text-slate-500 dark:text-slate-400 text-xs md:text-sm font-semibold">
                Complete your order summary details and choose your preferred checkout channel.
            </p>
        </div>

        <!-- Alert Notifications -->
        @if (session()->has('error'))
            <div
                class="max-w-4xl mx-auto mb-6 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900/50 text-rose-600 dark:text-rose-300 text-xs font-semibold">
                <i class="fas fa-exclamation-circle mr-1.5"></i> {{ session('error') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start max-w-4xl mx-auto">
            <!-- Left: Order Summary (5 cols) -->
            <div
                class="lg:col-span-5 bg-white/80 dark:bg-slate-800/80 backdrop-blur-md border border-slate-100 dark:border-slate-700/50 p-6 rounded-[2rem] shadow-sm space-y-6">
                <h3 class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Order Summary
                </h3>

                <div class="space-y-4">
                    <div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Product
                            Name</span>
                        <span
                            class="text-base font-extrabold text-slate-800 dark:text-white font-cute block mt-0.5">Subscription:
                            {{ $plan->name }}</span>
                    </div>

                    <div class="space-y-2 pt-2">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Subscription
                            Limits</span>
                        <div class="space-y-1.5 text-xs text-slate-600 dark:text-slate-300 font-semibold">
                            <div class="flex justify-between">
                                <span class="text-slate-400">Max whitelist IPs:</span>
                                <span>{{ $plan->max_whitelist_ips }} IP</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-400">Rate Limit:</span>
                                <span>{{ number_format($plan->limit_per_minute) }} / min</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-400">Daily Quota:</span>
                                <span>{{ number_format($plan->limit_per_day) }} / day</span>
                            </div>
                        </div>
                    </div>

                    <hr class="border-slate-100 dark:border-slate-700/50">

                    <div class="space-y-2 text-xs font-semibold text-slate-600 dark:text-slate-300">
                        <div class="flex justify-between">
                            <span class="text-slate-400">Subtotal:</span>
                            <span>Rp {{ number_format($amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Gateway Fee (0.71%):</span>
                            <span>Rp {{ number_format($fee, 0, ',', '.') }}</span>
                        </div>
                        <hr class="border-slate-100 dark:border-slate-700/50 my-2">
                        <div class="flex justify-between items-baseline pt-1">
                            <span class="font-extrabold text-slate-800 dark:text-white text-sm">Total:</span>
                            <span class="text-lg font-black text-pink-500 font-sans">Rp
                                {{ number_format($finalAmount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Select Gateway & Customer Info Form (7 cols) -->
            <div
                class="lg:col-span-7 bg-white/80 dark:bg-slate-800/80 backdrop-blur-md border border-slate-100 dark:border-slate-700/50 p-6 rounded-[2rem] shadow-sm space-y-6">
                <h3 class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Billing Details
                </h3>

                <form action="{{ route('dashboard.pay.process', $plan->id) }}" method="POST" class="space-y-6">
                    @csrf

                    <!-- Selection Payment Method -->
                    <div class="space-y-2">
                        <label
                            class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">Choose
                            Payment Method</label>
                        <label
                            class="relative flex items-center justify-between p-4 rounded-2xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-pink-500/30 text-slate-700 dark:text-slate-200 cursor-pointer transition-all hover:bg-slate-50 dark:hover:bg-[#11131e]/80">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="payment_method" value="qris" checked
                                    class="w-4 h-4 text-pink-500 focus:ring-pink-500/20 border-slate-300 dark:border-slate-800 bg-slate-50 dark:bg-[#11131e] cursor-pointer">
                                <div class="flex flex-col">
                                    <span class="text-xs font-extrabold tracking-wide">QRIS</span>
                                    <span class="text-[10px] text-slate-400 mt-0.5">Pay instantly with any e-wallet or
                                        mobile banking app.</span>
                                </div>
                            </div>
                            <div class="flex items-center">
                                <!-- QRIS icon placeholder or tag -->
                                <span
                                    class="text-[9px] font-bold px-2 py-0.5 rounded bg-pink-500/10 text-pink-500 uppercase tracking-wider">QRIS</span>
                            </div>
                        </label>
                    </div>

                    <!-- Fields -->
                    <div class="space-y-4">
                        <!-- Email -->
                        <div class="space-y-1">
                            <label for="email"
                                class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">Email
                                Address</label>
                            <input type="email" id="email" name="email" value="{{ $user->email }}"
                                class="w-full px-4 py-2.5 rounded-xl bg-slate-100/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-500 dark:text-slate-400 text-xs outline-none transition-all font-semibold cursor-not-allowed"
                                readonly>
                        </div>

                        <!-- Phone -->
                        <div class="space-y-1">
                            <label for="phone"
                                class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">Phone
                                Number (WhatsApp)</label>
                            <input type="text" id="phone" name="phone" value="{{ $user->phone }}"
                                class="w-full px-4 py-2.5 rounded-xl bg-slate-100/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-500 dark:text-slate-400 text-xs outline-none transition-all font-semibold cursor-not-allowed"
                                readonly>
                            <span class="text-[9px] text-slate-400 dark:text-slate-500 block mt-0.5">Automatically linked from your profile account.</span>
                        </div>
                    </div>

                    <!-- Submit -->
                    <button type="submit"
                        class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-pink-500 to-rose-500 text-white font-extrabold text-xs uppercase tracking-widest text-center shadow-lg shadow-pink-500/20 transition-all hover:scale-[1.02] cursor-pointer">
                        Proceed to Payment
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection