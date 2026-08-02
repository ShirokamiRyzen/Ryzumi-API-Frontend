<?php

use Livewire\Component;
use App\Models\BackendConfig;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

new class extends Component
{
    public $searchIp = '';
    public $isChecked = false;
    public $isWhitelisted = false;
    public $isBlacklisted = false;
    public $checkedIp = '';
    public $errorMessage = '';

    public function mount()
    {
        // Initialize search IP with the user's client IP
        $this->searchIp = request()->ip();
    }

    public function checkIp()
    {
        $this->validate([
            'searchIp' => 'required|ip',
        ], [
            'searchIp.required' => 'Please enter an IP address.',
            'searchIp.ip' => 'Please enter a valid IPv4 or IPv6 address.',
        ]);

        $this->errorMessage = '';
        $this->isChecked = false;
        $this->checkedIp = $this->searchIp;

        try {
            // Check blacklist database record
            $this->isBlacklisted = \App\Models\BlacklistedIp::where('ip_address', $this->searchIp)->exists();

            // Check whitelist database record
            $this->isWhitelisted = \App\Models\UserIp::where('ip_address', $this->searchIp)->exists();

            $this->isChecked = true;
        } catch (\Exception $e) {
            Log::error('IP Check database lookup failed: ' . $e->getMessage());
            $this->errorMessage = 'An error occurred while inspecting the database. Please try again.';
        }
    }

    public function useCurrentIp()
    {
        $this->searchIp = request()->ip();
    }
};
?>

<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div>
        <h2 class="text-2xl font-extrabold text-slate-800 dark:text-white font-cute">{{ __('IP Checker') }}</h2>
        <p class="text-xs text-slate-400 mt-1">{{ __('Check if any client IP address is Whitelisted, Blacklisted, or Unregistered in our network.') }}</p>
    </div>

    <!-- Main Card -->
    <div class="glass-card-static p-6 md:p-8 rounded-[2rem] shadow-sm space-y-6">
        <form wire:submit.prevent="checkIp" class="space-y-4 max-w-2xl">
            <div class="space-y-1">
                <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block mb-1.5">{{ __('Enter IP Address') }}</label>
                <div class="flex gap-2">
                    <div class="relative flex-1">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <i class="fas fa-network-wired text-sm"></i>
                        </span>
                        <input type="text" wire:model.defer="searchIp"
                            class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                            placeholder="e.g. 192.168.1.1">
                    </div>
                    <button type="button" wire:click="useCurrentIp"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-[#1c1e2d] text-slate-600 dark:text-slate-300 font-bold text-xs transition-colors cursor-pointer whitespace-nowrap">
                        {{ __('Detect My IP') }}
                    </button>
                </div>
                @error('searchIp') <span class="text-rose-500 text-[10px] font-semibold block mt-1"><i class="fas fa-circle-exclamation mr-1"></i>{{ $message }}</span> @enderror
            </div>

            <button type="submit"
                class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-pink-500 to-rose-500 hover:from-pink-600 hover:to-rose-600 text-white font-bold text-xs shadow-md shadow-pink-500/10 transition-all cursor-pointer flex items-center gap-2">
                <span wire:loading wire:target="checkIp" class="flex items-center justify-center">
                    <i class="fas fa-circle-notch fa-spin"></i>
                </span>
                <span>{{ __('Check IP Status') }}</span>
            </button>
        </form>

        <!-- Error Notification -->
        @if ($errorMessage)
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/20 border border-rose-200/50 dark:border-rose-900/30 text-rose-600 dark:text-rose-400 text-xs font-semibold flex items-center gap-2">
                <i class="fas fa-exclamation-circle text-sm"></i>
                <span>{{ $errorMessage }}</span>
            </div>
        @endif

        <!-- Check Result Banners -->
        @if ($isChecked)
            <div class="pt-6 border-t border-slate-100 dark:border-[#202230]">
                <h3 class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest mb-4">{{ __('Inspection Result') }}</h3>
                
                @if ($isBlacklisted)
                    <!-- BLACKLISTED -->
                    <div class="p-6 rounded-[1.5rem] bg-rose-50/50 dark:bg-rose-950/5 border border-rose-200 dark:border-rose-900/30 flex flex-col md:flex-row items-center gap-5">
                        <div class="w-12 h-12 rounded-xl bg-rose-100 dark:bg-rose-900/30 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                            <i class="fas fa-ban text-xl"></i>
                        </div>
                        <div class="space-y-1 text-center md:text-left">
                            <h4 class="text-base font-extrabold text-rose-600 dark:text-rose-400 font-cute">{{ __('IP is Blacklisted') }}</h4>
                            <p class="text-xs text-rose-500 dark:text-rose-400/80 leading-relaxed">
                                {{ __('The IP address') }} <strong class="underline select-all">{{ $checkedIp }}</strong> {{ __('is currently') }} <strong>{{ __('Blacklisted') }}</strong> {{ __('on our platform. This IP is blocked from initiating any API requests or accessing any endpoint.') }}
                            </p>
                        </div>
                    </div>
                @elseif ($isWhitelisted)
                    <!-- WHITELISTED -->
                    <div class="p-6 rounded-[1.5rem] bg-emerald-50/50 dark:bg-emerald-950/5 border border-emerald-200 dark:border-emerald-900/30 flex flex-col md:flex-row items-center gap-5">
                        <div class="w-12 h-12 rounded-xl bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                            <i class="fas fa-check-circle text-xl"></i>
                        </div>
                        <div class="space-y-1 text-center md:text-left">
                            <h4 class="text-base font-extrabold text-emerald-600 dark:text-emerald-400 font-cute">{{ __('IP is Whitelisted') }}</h4>
                            <p class="text-xs text-emerald-500 dark:text-emerald-400/80 leading-relaxed">
                                {{ __('The IP address') }} <strong class="underline select-all">{{ $checkedIp }}</strong> {{ __('is successfully') }} <strong>{{ __('Whitelisted') }}</strong> {{ __('on our network. It is fully authorized to perform requests subject to its associated user subscription limits.') }}
                            </p>
                        </div>
                    </div>
                @else
                    <!-- UNREGISTERED (NEITHER) -->
                    <div class="p-6 rounded-[1.5rem] bg-amber-50/50 dark:bg-amber-950/5 border border-amber-200 dark:border-amber-900/30 flex flex-col md:flex-row items-center gap-5">
                        <div class="w-12 h-12 rounded-xl bg-amber-100 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                            <i class="fas fa-circle-exclamation text-xl"></i>
                        </div>
                        <div class="space-y-1 text-center md:text-left">
                            <h4 class="text-base font-extrabold text-amber-600 dark:text-amber-400 font-cute">{{ __('IP is Unregistered') }}</h4>
                            <p class="text-xs text-amber-500 dark:text-amber-400/80 leading-relaxed">
                                {{ __('The IP address') }} <strong class="underline select-all">{{ $checkedIp }}</strong> {{ __('is') }} <strong>{{ __('Neither Whitelisted nor Blacklisted') }}</strong>. {{ __('To use the API from this IP, you must whitelist it under your dashboard\'s') }} <strong>{{ __('IP Manager') }}</strong> {{ __('first.') }}
                            </p>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
