<?php

use Livewire\Component;
use App\Models\Plan;
use App\Models\User;
use App\Models\UserIp;
use Illuminate\Support\Facades\Cache;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public $perPage = 10;

    public function updatedPerPage()
    {
        $this->resetPage();
    }

    // Active Tab: 'templates' or 'users'
    public $activeTab = 'templates';

    // Plan Template fields
    public $planName = '';
    public $planPrice = 0;
    public $planDurationType = 'lifetime'; // 'days', 'lifetime'
    public $planDurationValue = ''; // numeric days
    public $planMaxWhitelistIps = 1;
    public $planLimitPerMinute = 200;
    public $planLimitPerDay = 10000;
    public $planIsDefault = false;
    public $editingPlanId = null;

    // User Plan assignment fields
    public $editingUserId = null;
    public $userPlanId = '';
    public $userDurationType = 'lifetime'; // 'days', 'lifetime'
    public $userDurationValue = 30; // numeric days
    public $userMaxWhitelistIps = ''; // override
    public $userLimitPerMinute = ''; // override
    public $userLimitPerDay = ''; // override

    // Search query for users
    public $searchUser = '';

    public function setTab($tab)
    {
        $this->activeTab = $tab;
        $this->resetPlanFields();
        $this->resetUserFields();
    }

    // Save Plan Template
    public function savePlan()
    {
        $this->validate([
            'planName' => 'required|string|max:255',
            'planPrice' => 'required|integer|min:0',
            'planDurationType' => 'required|in:days,lifetime',
            'planDurationValue' => 'required_if:planDurationType,days|nullable|integer|min:1',
            'planMaxWhitelistIps' => 'required|integer|min:0',
            'planLimitPerMinute' => 'required|integer|min:1',
            'planLimitPerDay' => 'required|integer|min:1',
        ]);

        $data = [
            'name' => $this->planName,
            'price' => (int)$this->planPrice,
            'duration_type' => $this->planDurationType,
            'duration_value' => $this->planDurationType === 'lifetime' ? null : (int)$this->planDurationValue,
            'max_whitelist_ips' => (int)$this->planMaxWhitelistIps,
            'limit_per_minute' => (int)$this->planLimitPerMinute,
            'limit_per_day' => (int)$this->planLimitPerDay,
            'is_default' => (bool)$this->planIsDefault,
        ];

        if ($this->planIsDefault) {
            // Set all other plans to not default
            Plan::where('id', '!=', $this->editingPlanId)->update(['is_default' => false]);
        }

        if ($this->editingPlanId) {
            $plan = Plan::find($this->editingPlanId);
            if ($plan) {
                $plan->update($data);
                $this->clearIPCacheForPlan($plan->id);
                session()->flash('success', 'Plan template "' . $plan->name . '" updated successfully.');
            }
        } else {
            $plan = Plan::create($data);
            session()->flash('success', 'Plan template "' . $plan->name . '" created successfully.');
        }

        $this->resetPlanFields();
    }

    public function editPlan($id)
    {
        $plan = Plan::find($id);
        if ($plan) {
            $this->editingPlanId = $plan->id;
            $this->planName = $plan->name;
            $this->planPrice = $plan->price;
            $this->planDurationType = $plan->duration_type;
            $this->planDurationValue = $plan->duration_value;
            $this->planMaxWhitelistIps = $plan->max_whitelist_ips;
            $this->planLimitPerMinute = $plan->limit_per_minute;
            $this->planLimitPerDay = $plan->limit_per_day;
            $this->planIsDefault = $plan->is_default;
        }
    }

    public function deletePlan($id)
    {
        $plan = Plan::find($id);
        if ($plan) {
            if ($plan->is_default) {
                session()->flash('error', 'Cannot delete default plan. Set another plan as default first.');
                return;
            }
            
            // Clear cached IP auth for users under this plan before dissociation
            $this->clearIPCacheForPlan($plan->id);

            // Dissociate from users (set plan_id to null or assign default plan if possible)
            $defaultPlan = Plan::where('is_default', true)->first();
            User::where('plan_id', $plan->id)->update([
                'plan_id' => $defaultPlan ? $defaultPlan->id : null,
            ]);

            $plan->delete();
            session()->flash('success', 'Plan template deleted successfully.');
        }
    }

    public function setAsDefaultPlan($id)
    {
        Plan::where('id', '!=', $id)->update(['is_default' => false]);
        Plan::where('id', $id)->update(['is_default' => true]);
        
        // Clear all IP auth caches in chunks to prevent memory bottlenecks on production
        UserIp::chunk(500, function ($ips) {
            foreach ($ips as $ip) {
                Cache::forget('ip_auth_' . str_replace(':', '_', $ip->ip_address));
            }
        });

        session()->flash('success', 'Default plan set successfully.');
    }

    public function resetPlanFields()
    {
        $this->editingPlanId = null;
        $this->planName = '';
        $this->planPrice = 0;
        $this->planDurationType = 'lifetime';
        $this->planDurationValue = '';
        $this->planMaxWhitelistIps = 1;
        $this->planLimitPerMinute = 200;
        $this->planLimitPerDay = 10000;
        $this->planIsDefault = false;
    }

    // Load User details for plan override edit
    public function selectUserForPlan($userId)
    {
        $user = User::find($userId);
        if ($user) {
            $this->editingUserId = $user->id;
            $this->userPlanId = $user->plan_id ?? '';
            
            if ($user->plan_expired_at) {
                $this->userDurationType = 'days';
                $this->userDurationValue = max(1, now()->diffInDays($user->plan_expired_at, false));
            } else {
                $this->userDurationType = 'lifetime';
                $this->userDurationValue = 30;
            }

            $this->userMaxWhitelistIps = $user->max_whitelist_ips ?? '';
            $this->userLimitPerMinute = $user->limit_per_minute ?? '';
            $this->userLimitPerDay = $user->limit_per_day ?? '';
        }
    }

    // Save User specific plan overrides
    public function saveUserPlan()
    {
        $this->validate([
            'editingUserId' => 'required',
            'userPlanId' => 'required|exists:plans,id',
            'userDurationType' => 'required|in:days,lifetime',
            'userDurationValue' => 'required_if:userDurationType,days|nullable|integer|min:1',
            'userMaxWhitelistIps' => 'nullable|integer|min:0',
            'userLimitPerMinute' => 'nullable|integer|min:1',
            'userLimitPerDay' => 'nullable|integer|min:1',
        ]);

        $user = User::find($this->editingUserId);
        if ($user) {
            $expiredAt = null;
            if ($this->userDurationType === 'days') {
                $expiredAt = now()->addDays((int)$this->userDurationValue);
            }

            $user->update([
                'plan_id' => $this->userPlanId,
                'plan_expired_at' => $expiredAt,
                'max_whitelist_ips' => $this->userMaxWhitelistIps === '' ? null : (int)$this->userMaxWhitelistIps,
                'limit_per_minute' => $this->userLimitPerMinute === '' ? null : (int)$this->userLimitPerMinute,
                'limit_per_day' => $this->userLimitPerDay === '' ? null : (int)$this->userLimitPerDay,
            ]);

            // Clear cached IP auth for this user's IPs
            foreach ($user->ips as $ip) {
                Cache::forget('ip_auth_' . str_replace(':', '_', $ip->ip_address));
            }

            session()->flash('user_success', 'User plan configuration updated successfully.');
            $this->resetUserFields();
        }
    }

    public function resetUserFields()
    {
        $this->editingUserId = null;
        $this->userPlanId = '';
        $this->userDurationType = 'lifetime';
        $this->userDurationValue = 30;
        $this->userMaxWhitelistIps = '';
        $this->userLimitPerMinute = '';
        $this->userLimitPerDay = '';
    }

    private function clearIPCacheForPlan($planId)
    {
        $userIds = User::where('plan_id', $planId)->pluck('id');
        if ($userIds->isNotEmpty()) {
            UserIp::whereIn('user_id', $userIds)->chunk(500, function ($ips) {
                foreach ($ips as $ip) {
                    Cache::forget('ip_auth_' . str_replace(':', '_', $ip->ip_address));
                }
            });
        }
    }
};
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="mb-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-800 dark:text-white ">{{ __('Plan Manager') }}</h2>
            <p class="text-xs text-slate-400 mt-1">{{ __('Configure global plan templates and override custom limits for specific API users.') }}</p>
        </div>
        
        <!-- Tab Switchers -->
        <div class="flex gap-2 bg-slate-100 dark:bg-muted/50 p-1 rounded-lg border border-slate-200 dark:border-border self-start">
            <button wire:click="setTab('templates')"
                wire:loading.attr="disabled"
                wire:target="setTab"
                class="px-4 py-2 text-xs font-bold rounded-xl transition-all cursor-pointer {{ $activeTab === 'templates' ? 'bg-rose-600 text-white shadow-md shadow-pink-500/10' : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200' }} disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center">
                <span wire:loading.remove wire:target="setTab('templates')"><i class="fas fa-gem mr-1.5"></i> {{ __('Plan Templates') }}</span>
                <span wire:loading wire:target="setTab('templates')" class="inline-flex items-center gap-1.5">
                    <i class="fas fa-spinner fa-spin"></i> {{ __('Loading...') }}
                </span>
            </button>
            <button wire:click="setTab('users')"
                wire:loading.attr="disabled"
                wire:target="setTab"
                class="px-4 py-2 text-xs font-bold rounded-xl transition-all cursor-pointer {{ $activeTab === 'users' ? 'bg-rose-600 text-white shadow-md shadow-pink-500/10' : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200' }} disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center">
                <span wire:loading.remove wire:target="setTab('users')"><i class="fas fa-users mr-1.5"></i> {{ __('User Plans') }}</span>
                <span wire:loading wire:target="setTab('users')" class="inline-flex items-center gap-1.5">
                    <i class="fas fa-spinner fa-spin"></i> {{ __('Loading...') }}
                </span>
            </button>
        </div>
    </div>

    <!-- Alert Notifications -->
    @if (session()->has('success'))
        <div class="hidden" wire:key="flash-plans-success-{{ \Illuminate\Support\Str::uuid() }}" x-data x-init="window.showToast(@js(__('Success!')), @js(session('success')), 'success')"></div>
    @endif
    @if (session()->has('error'))
        <div class="hidden" wire:key="flash-plans-error-{{ \Illuminate\Support\Str::uuid() }}" x-data x-init="window.showToast(@js(__('Error!')), @js(session('error')), 'error')"></div>
    @endif

    @if ($activeTab === 'templates')
        <!-- ================= TAB 1: PLAN TEMPLATES ================= -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <!-- Form Card -->
            <div class="bg-white dark:bg-card border border-slate-200 dark:border-border p-6 rounded-lg shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider mb-2 ">
                    {{ $editingPlanId ? __('Edit Plan Template') : __('CREATE PLAN TEMPLATE') }}
                </h3>

                <form wire:submit.prevent="savePlan" class="space-y-4">
                    <!-- Name -->
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ __('PLAN NAME') }}</label>
                        <input type="text" wire:model.defer="planName"
                            class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                            placeholder="e.g. Starter Plan, VIP Plan">
                        @error('planName') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                    </div>

                    <!-- Price (IDR) -->
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ __('PRICE (IDR)') }}</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-xs text-slate-400 font-bold">Rp</span>
                            <input type="number" wire:model.defer="planPrice"
                                class="w-full pl-9 pr-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                                placeholder="e.g. 50000">
                        </div>
                        @error('planPrice') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                    </div>

                    <!-- Duration Type -->
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ __('DURATION TYPE') }}</label>
                            <select wire:model.live="planDurationType"
                                class="w-full px-3 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold cursor-pointer">
                                <option value="lifetime">{{ __('Lifetime Access') }}</option>
                                <option value="days">{{ __('Limit Days') }}</option>
                            </select>
                        </div>

                        <!-- Duration Value -->
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ __('DURATION (DAYS)') }}</label>
                            <input type="number" wire:model.defer="planDurationValue"
                                class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold {{ $planDurationType === 'lifetime' ? 'opacity-50 bg-slate-200 dark:bg-muted cursor-not-allowed' : '' }}"
                                placeholder="e.g. 30"
                                {{ $planDurationType === 'lifetime' ? 'disabled' : '' }}>
                            @error('planDurationValue') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <!-- IP Whitelisting limit -->
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ __('MAX WHITELIST IP') }}</label>
                        <input type="number" wire:model.defer="planMaxWhitelistIps"
                            class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                            placeholder="e.g. 3">
                        @error('planMaxWhitelistIps') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                    </div>

                    <!-- Limits -->
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ __('REQ / MINUTE') }}</label>
                            <input type="number" wire:model.defer="planLimitPerMinute"
                                class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                                placeholder="e.g. 200">
                            @error('planLimitPerMinute') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                        </div>

                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ __('REQ / DAY') }}</label>
                            <input type="number" wire:model.defer="planLimitPerDay"
                                class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                                placeholder="e.g. 10000">
                            @error('planLimitPerDay') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <!-- Set as default checkbox -->
                    <div class="flex items-center gap-3 pt-2">
                        <input type="checkbox" id="planIsDefault" wire:model="planIsDefault"
                            class="w-4 h-4 rounded text-rose-500 focus:ring-rose-500/20 border-slate-300 dark:border-border bg-slate-50 dark:bg-muted/50">
                        <label for="planIsDefault" class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider select-none cursor-pointer">{{ __('SET AS DEFAULT PLAN') }}</label>
                    </div>

                    <!-- Actions buttons -->
                    <div class="flex gap-2 pt-2">
                        <button type="submit"
                            wire:loading.attr="disabled"
                            wire:target="savePlan"
                            class="flex-1 py-2.5 rounded-xl bg-primary hover:bg-rose-700 dark:hover:bg-rose-500 text-white font-bold text-xs shadow-md shadow-pink-500/10 transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed inline-flex justify-center items-center gap-1.5">
                            <span wire:loading.remove wire:target="savePlan">{{ $editingPlanId ? __('Update Template') : __('Create Template') }}</span>
                            <span wire:loading wire:target="savePlan" class="inline-flex items-center gap-1.5">
                                <i class="fas fa-spinner fa-spin"></i> {{ __('Saving...') }}
                            </span>
                        </button>
                        @if ($editingPlanId)
                            <button type="button" wire:click="resetPlanFields"
                                wire:loading.attr="disabled"
                                wire:target="resetPlanFields, savePlan"
                                class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-border text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-accent font-bold text-xs transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                                {{ __('Cancel') }}
                            </button>
                        @endif
                    </div>
                </form>
            </div>

            <!-- List Card -->
            <div class="lg:col-span-2 bg-white dark:bg-card border border-slate-200 dark:border-border p-6 rounded-lg shadow-sm overflow-hidden">
                <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider mb-6 ">{{ __('CONFIGURED PLANS') }}</h3>

                <div class="overflow-x-auto border border-slate-200 dark:border-border rounded-lg custom-scrollbar">
                    <table class="w-full text-left border-collapse min-w-[650px]">
                        <thead class="bg-slate-100/80 dark:bg-muted/50 text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-border">
                            <tr class="text-[9px] font-bold uppercase tracking-widest whitespace-nowrap">
                                <th class="py-3.5 px-4">{{ __('PLAN DETAILS') }}</th>
                                <th class="py-3.5 px-4">{{ __('DURATION') }}</th>
                                <th class="py-3.5 px-4">{{ __('LIMITS') }}</th>
                                <th class="py-3.5 px-4">{{ __('STATUS') }}</th>
                                <th class="py-3.5 px-4 text-right">{{ __('ACTIONS') }}</th>
                            </tr>
                        </thead>
                        <tbody wire:key="plans-tbody-page-{{ $this->getPage('plans_page') }}" class="divide-y divide-slate-100 dark:divide-border text-xs page-transition">
                            @php
                                $plans = Plan::paginate($this->perPage, ['*'], 'plans_page', $this->getPage('plans_page'));
                            @endphp
                            @forelse ($plans as $plan)
                                <tr wire:key="plan-row-{{ $plan->id }}" class="hover:bg-slate-50/50 dark:hover:bg-muted/40 transition-colors">
                                    <td class="py-3.5 px-3">
                                        <span class="font-bold text-slate-700 dark:text-slate-200 block">{{ $plan->name }}</span>
                                        <span class="text-[10px] text-slate-400 block mt-0.5">Rp {{ number_format($plan->price, 0, ',', '.') }}</span>
                                    </td>
                                    <td class="py-3.5 px-3 font-semibold text-slate-600 dark:text-slate-300">
                                        @if($plan->duration_type === 'lifetime')
                                            <span class="text-emerald-500 font-bold"><i class="fas fa-infinity text-[10px]"></i> Lifetime</span>
                                        @else
                                            <span>{{ $plan->duration_value }} Days</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-3 space-y-1 font-semibold text-slate-500 dark:text-slate-400 text-[11px]">
                                        <div><i class="fas fa-shield-halved text-[9px] mr-1 text-slate-400"></i> Max IP: <span class="text-slate-700 dark:text-slate-200">{{ $plan->max_whitelist_ips }}</span></div>
                                        <div><i class="fas fa-bolt text-[9px] mr-1 text-slate-400"></i> Speed limit: <span class="text-slate-700 dark:text-slate-200">{{ number_format($plan->limit_per_minute) }}/m</span></div>
                                        <div><i class="fas fa-chart-bar text-[9px] mr-1 text-slate-400"></i> Daily quota: <span class="text-slate-700 dark:text-slate-200">{{ number_format($plan->limit_per_day) }}/d</span></div>
                                    </td>
                                    <td class="py-3.5 px-3">
                                        @if ($plan->is_default)
                                            <span class="px-2 py-0.5 rounded-md text-[8px] font-bold bg-rose-500/10 dark:bg-rose-600/10 text-rose-600 dark:text-rose-400 border border-rose-500/25 dark:border-rose-500/30">DEFAULT</span>
                                        @else
                                            <button wire:loading.attr="disabled"
                                                wire:target="setAsDefaultPlan({{ $plan->id }})"
                                                @click="Swal.fire({
                                                    title: 'Set Default Plan?',
                                                    text: 'Are you sure you want to set this plan as the default for newly registered users?',
                                                    icon: 'question',
                                                    showCancelButton: true,
                                                    background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                                                    color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
                                                    confirmButtonColor: '#ec4899',
                                                    cancelButtonColor: '#64748b',
                                                    confirmButtonText: 'Yes, set default'
                                                }).then((result) => {
                                                    if (result.isConfirmed) {
                                                        $wire.setAsDefaultPlan({{ $plan->id }});
                                                    }
                                                })"
                                                title="Set Default Plan"
                                                class="w-8 h-8 rounded-lg bg-rose-600/10 hover:bg-rose-600 text-rose-500 hover:text-white border border-rose-500/30 transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center justify-center">
                                                <i wire:loading.remove wire:target="setAsDefaultPlan({{ $plan->id }})" class="fas fa-star text-xs"></i>
                                                <i wire:loading wire:target="setAsDefaultPlan({{ $plan->id }})" class="fas fa-spinner fa-spin text-xs"></i>
                                            </button>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-3 text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <button wire:click="editPlan({{ $plan->id }})" title="Edit Plan"
                                                onclick="document.getElementById('main-content-scroll')?.scrollTo({ top: 0, behavior: 'smooth' })"
                                                wire:loading.attr="disabled"
                                                wire:target="editPlan({{ $plan->id }})"
                                                class="w-8 h-8 rounded-lg border border-slate-200 dark:border-border text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-accent transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center justify-center">
                                                <i wire:loading.remove wire:target="editPlan({{ $plan->id }})" class="fas fa-edit text-xs"></i>
                                                <i wire:loading wire:target="editPlan({{ $plan->id }})" class="fas fa-spinner fa-spin text-xs"></i>
                                            </button>
                                            <button wire:loading.attr="disabled"
                                                wire:target="deletePlan({{ $plan->id }})"
                                                @click="Swal.fire({
                                                    title: 'Delete Plan Template?',
                                                    text: 'Are you sure you want to delete this plan template? Users currently assigned to this plan will revert to the default plan.',
                                                    icon: 'warning',
                                                    showCancelButton: true,
                                                    background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                                                    color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
                                                    confirmButtonColor: '#f43f5e',
                                                    cancelButtonColor: '#64748b',
                                                    confirmButtonText: 'Yes, delete template'
                                                }).then((result) => {
                                                    if (result.isConfirmed) {
                                                        $wire.deletePlan({{ $plan->id }});
                                                    }
                                                })"
                                                title="Delete Plan"
                                                class="w-8 h-8 rounded-lg bg-rose-500/10 hover:bg-rose-500 text-rose-500 hover:text-white border border-rose-500/30 transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center justify-center">
                                                <i wire:loading.remove wire:target="deletePlan({{ $plan->id }})" class="fas fa-trash text-xs"></i>
                                                <i wire:loading wire:target="deletePlan({{ $plan->id }})" class="fas fa-spinner fa-spin text-xs"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center text-slate-400 dark:text-slate-600 italic">No plan templates found. Create one.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Controls -->
                <div class="flex flex-col sm:flex-row justify-between items-center gap-4 mt-6 pt-4 border-t border-slate-100 dark:border-border">
                    <div class="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                        <span>Show</span>
                        <select wire:model.live="perPage" class="px-2 py-1.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 outline-none focus:border-rose-500 transition-all font-semibold cursor-pointer">
                            <option value="10">10</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="500">500</option>
                        </select>
                        <span>entries</span>
                    </div>
                    <div>
                        {{ $plans->links() }}
                    </div>
                </div>
            </div>
        </div>
    @else
        <!-- ================= TAB 2: USER PLAN ASSIGNMENTS ================= -->
        <!-- User plan notifications -->
        @if (session()->has('user_success'))
            <div class="hidden" wire:key="flash-plans-user-success-{{ \Illuminate\Support\Str::uuid() }}" x-data x-init="window.showToast(@js(__('Success!')), @js(session('user_success')), 'success')"></div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <!-- Left Panel: User Specific Overrides Form -->
            <div class="bg-white dark:bg-card border border-slate-200 dark:border-border p-6 rounded-lg shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider mb-2 ">
                    Modify User Plan Limits
                </h3>

                @if ($editingUserId)
                    @php
                        $selectedUser = User::find($editingUserId);
                    @endphp
                    @if ($selectedUser)
                        <div class="p-3 bg-rose-500/10/50 dark:bg-pink-950/5 border border-pink-100 dark:border-pink-900/20 rounded-lg text-xs space-y-1">
                            <div class="flex items-center justify-between">
                                <div class="font-bold text-slate-700 dark:text-slate-300">Target User Details</div>
                                @if ($selectedUser->is_suspended)
                                    <span class="px-1.5 py-0.5 rounded text-[8px] font-bold bg-rose-100 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-500/30 uppercase tracking-wider">{{ __('SUSPENDED') }}</span>
                                @endif
                            </div>
                            <div class="text-slate-500">Username: <strong class="text-rose-500">{{ $selectedUser->username }}</strong></div>
                            <div class="text-slate-500">Email: <strong class="text-slate-600 dark:text-slate-400">{{ $selectedUser->email }}</strong></div>
                            @if ($selectedUser->is_suspended && $selectedUser->suspended_note)
                                <div class="text-[10px] text-rose-500 font-normal italic mt-1" title="{{ $selectedUser->suspended_note }}">
                                    Note: {{ $selectedUser->suspended_note }}
                                </div>
                            @endif
                        </div>
                    @endif

                    <form wire:submit.prevent="saveUserPlan" class="space-y-4">
                        <!-- Select Template -->
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Base Plan Template</label>
                            <select wire:model="userPlanId"
                                class="w-full px-3 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold cursor-pointer">
                                <option value="">Select a template...</option>
                                @foreach(Plan::all() as $p)
                                    <option value="{{ $p->id }}">{{ $p->name }}</option>
                                @endforeach
                            </select>
                            @error('userPlanId') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                        </div>

                        <!-- Plan Duration -->
                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Duration Type</label>
                                <select wire:model.live="userDurationType"
                                    class="w-full px-3 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold cursor-pointer">
                                    <option value="lifetime">Lifetime</option>
                                    <option value="days">Limit Days</option>
                                </select>
                            </div>

                            <div class="space-y-1">
                                <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Days Remaining</label>
                                <input type="number" wire:model.defer="userDurationValue"
                                    class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold {{ $userDurationType === 'lifetime' ? 'opacity-50 bg-slate-200 dark:bg-muted cursor-not-allowed' : '' }}"
                                    placeholder="e.g. 30"
                                    {{ $userDurationType === 'lifetime' ? 'disabled' : '' }}>
                                @error('userDurationValue') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <!-- Limit Overrides -->
                        <div class="pt-2 border-t border-slate-100 dark:border-border">
                            <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block mb-2">Custom Override Limits (Optional)</span>
                            <p class="text-[9px] text-slate-400 mb-3">Leave inputs empty to inherit default values from base Plan template.</p>
                        </div>

                        <div class="space-y-3">
                            <!-- IP Override -->
                            <div class="space-y-1">
                                <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Override Max Whitelist IP</label>
                                <input type="number" wire:model.defer="userMaxWhitelistIps"
                                    class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                                    placeholder="e.g. Inherit template value">
                                @error('userMaxWhitelistIps') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                            </div>

                            <!-- Req/Minute & Day Override -->
                            <div class="grid grid-cols-2 gap-3">
                                <div class="space-y-1">
                                    <label class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Override Req/Min</label>
                                    <input type="number" wire:model.defer="userLimitPerMinute"
                                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                                        placeholder="Inherit">
                                    @error('userLimitPerMinute') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                                </div>

                                <div class="space-y-1">
                                    <label class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Override Req/Day</label>
                                    <input type="number" wire:model.defer="userLimitPerDay"
                                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                                        placeholder="Inherit">
                                    @error('userLimitPerDay') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Action buttons -->
                        <div class="flex gap-2 pt-2">
                            <button type="submit"
                                wire:loading.attr="disabled"
                                wire:target="saveUserPlan"
                                class="flex-1 py-2.5 rounded-xl bg-primary hover:bg-rose-700 dark:hover:bg-rose-500 text-white font-bold text-xs shadow-md shadow-pink-500/10 transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed inline-flex justify-center items-center gap-1.5">
                                <span wire:loading.remove wire:target="saveUserPlan">Save Assignments</span>
                                <span wire:loading wire:target="saveUserPlan" class="inline-flex items-center gap-1.5">
                                    <i class="fas fa-spinner fa-spin"></i> Saving...
                                </span>
                            </button>
                            <button type="button" wire:click="resetUserFields"
                                wire:loading.attr="disabled"
                                wire:target="resetUserFields, saveUserPlan"
                                class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-border text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-accent font-bold text-xs transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                                Cancel
                            </button>
                        </div>
                    </form>
                @else
                    <div class="p-6 text-center text-slate-400 dark:text-slate-600 bg-slate-50/50 dark:bg-background/10 rounded-lg italic text-xs">
                        <i class="fas fa-mouse-pointer block text-xl text-slate-300 dark:text-slate-700 mb-2"></i>
                        Select a user from the table on the right to edit their active plan and limit overrides.
                    </div>
                @endif
            </div>

            <!-- Right Panel: Users Table with search -->
            <div class="lg:col-span-2 bg-white dark:bg-card border border-slate-200 dark:border-border p-6 rounded-lg shadow-sm overflow-hidden space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider ">User Account Plans</h3>
                    
                    <!-- Search Input -->
                    <div class="relative w-full sm:w-64">
                        <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-[10px] text-slate-400"></i>
                        <input type="text" wire:model.live="searchUser"
                            class="w-full pl-9 pr-4 py-2 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                            placeholder="Search by username/email...">
                    </div>
                </div>

                <div class="overflow-x-auto border border-slate-200 dark:border-border rounded-lg custom-scrollbar">
                    <table class="w-full text-left border-collapse min-w-[700px]">
                        <thead class="bg-slate-100/80 dark:bg-muted/50 text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-border">
                            <tr class="text-[9px] font-bold uppercase tracking-widest whitespace-nowrap">
                                <th class="py-3.5 px-4">User Details</th>
                                <th class="py-3.5 px-4">Active Plan</th>
                                <th class="py-3.5 px-4">Limits Details</th>
                                <th class="py-3.5 px-4">Duration Status</th>
                                <th class="py-3.5 px-4 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody wire:key="userslist-tbody-page-{{ $this->getPage('users_page') }}" class="divide-y divide-slate-100 dark:divide-border text-xs page-transition">
                            @php
                                $usersQuery = User::query();
                                if ($searchUser) {
                                    $usersQuery->where(function($q) {
                                        $q->where('username', 'like', '%' . $this->searchUser . '%')
                                          ->orWhere('email', 'like', '%' . $this->searchUser . '%');
                                    });
                                }
                                $usersList = $usersQuery->with('plan')->paginate($this->perPage, ['*'], 'users_page', $this->getPage('users_page'));
                            @endphp

                            @forelse ($usersList as $user)
                                <tr wire:key="plan-user-row-{{ $user->id }}" class="hover:bg-slate-50/50 dark:hover:bg-muted/40 transition-colors {{ $editingUserId === $user->id ? 'bg-rose-500/10/20 dark:bg-rose-600/5' : '' }} {{ $user->is_suspended ? 'bg-rose-500/5' : '' }}">
                                    <td class="py-3.5 px-3">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-bold text-slate-700 dark:text-slate-200">{{ $user->username }}</span>
                                            @if ($user->is_suspended)
                                                <span class="px-1.5 py-0.5 rounded text-[8px] font-bold bg-rose-100 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-500/30 uppercase tracking-wider">{{ __('SUSPENDED') }}</span>
                                            @endif
                                        </div>
                                        <span class="text-[10px] text-slate-400 block mt-0.5">{{ $user->email }}</span>
                                        @if ($user->is_suspended && $user->suspended_note)
                                            <span class="text-[9px] text-rose-500/70 font-normal italic mt-0.5 max-w-xs truncate block" title="{{ $user->suspended_note }}">
                                                {{ __('Note:') }} {{ $user->suspended_note }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-3">
                                        @if ($user->plan)
                                            <span class="font-bold text-slate-700 dark:text-slate-300 block">{{ $user->plan->name }}</span>
                                        @else
                                            <span class="italic text-slate-400 block">No Active Plan</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-3 space-y-1 text-[10px] text-slate-500 dark:text-slate-400">
                                        <!-- Max Whitelist IP info -->
                                        <div>
                                            IP Limit: 
                                            <strong class="text-slate-700 dark:text-slate-200">{{ $user->getEffectiveMaxWhitelistIps() }}</strong>
                                            @if(!is_null($user->max_whitelist_ips))
                                                <span class="text-[8px] bg-amber-100 dark:bg-amber-950/20 text-amber-600 dark:text-amber-400 px-1 py-0.2 rounded font-bold ml-1">OVERRIDE</span>
                                            @endif
                                        </div>
                                        <!-- Rate limit per min info -->
                                        <div>
                                            Req/Min: 
                                            <strong class="text-slate-700 dark:text-slate-200">{{ number_format($user->getEffectiveLimitPerMinute()) }}</strong>
                                            @if(!is_null($user->limit_per_minute))
                                                <span class="text-[8px] bg-amber-100 dark:bg-amber-950/20 text-amber-600 dark:text-amber-400 px-1 py-0.2 rounded font-bold ml-1">OVERRIDE</span>
                                            @endif
                                        </div>
                                        <!-- Daily quota info -->
                                        <div>
                                            Req/Day: 
                                            <strong class="text-slate-700 dark:text-slate-200">{{ number_format($user->getEffectiveLimitPerDay()) }}</strong>
                                            @if(!is_null($user->limit_per_day))
                                                <span class="text-[8px] bg-amber-100 dark:bg-amber-950/20 text-amber-600 dark:text-amber-400 px-1 py-0.2 rounded font-bold ml-1">OVERRIDE</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-3 font-semibold text-slate-600 dark:text-slate-400">
                                        @if($user->is_suspended)
                                            <span class="px-2 py-0.5 rounded text-[8px] font-bold bg-rose-100 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-500/30 uppercase tracking-wider">SUSPENDED</span>
                                            @if($user->suspended_note)
                                                <span class="text-[9px] text-rose-500/80 block mt-1 italic truncate max-w-[140px]" title="{{ $user->suspended_note }}">{{ $user->suspended_note }}</span>
                                            @endif
                                        @elseif($user->isPlanExpired())
                                            <span class="px-2 py-0.5 rounded text-[8px] font-bold bg-rose-100 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-500/30">EXPIRED</span>
                                            <span class="text-[9px] text-slate-400 block mt-1">On {{ $user->plan_expired_at->format('d M Y') }}</span>
                                        @elseif($user->plan_expired_at)
                                            <span class="px-2 py-0.5 rounded text-[8px] font-bold bg-emerald-100 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/30">ACTIVE</span>
                                            <span class="text-[9px] text-slate-400 block mt-1">{{ now()->diffInDays($user->plan_expired_at) }} Days Left</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded text-[8px] font-bold bg-emerald-100 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/30">LIFETIME</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-3 text-right">
                                        <button wire:click="selectUserForPlan({{ $user->id }})"
                                            onclick="document.getElementById('main-content-scroll')?.scrollTo({ top: 0, behavior: 'smooth' })"
                                            wire:loading.attr="disabled"
                                            wire:target="selectUserForPlan({{ $user->id }})"
                                            title="Modify Plan"
                                            class="w-8 h-8 rounded-lg border border-slate-200 dark:border-border text-slate-600 dark:text-slate-300 hover:bg-rose-600 hover:text-white dark:hover:bg-rose-600 hover:border-rose-500 transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center justify-center">
                                            <i wire:loading.remove wire:target="selectUserForPlan({{ $user->id }})" class="fas fa-pen-to-square text-xs"></i>
                                            <i wire:loading wire:target="selectUserForPlan({{ $user->id }})" class="fas fa-spinner fa-spin text-xs"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center text-slate-400 dark:text-slate-600 italic">No users found matching query.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Controls -->
                <div class="flex flex-col sm:flex-row justify-between items-center gap-4 mt-6 pt-4 border-t border-slate-100 dark:border-border">
                    <div class="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                        <span>Show</span>
                        <select wire:model.live="perPage" class="px-2 py-1.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 outline-none focus:border-rose-500 transition-all font-semibold cursor-pointer">
                            <option value="10">10</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="500">500</option>
                        </select>
                        <span>entries</span>
                    </div>
                    <div>
                        {{ $usersList->links() }}
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
