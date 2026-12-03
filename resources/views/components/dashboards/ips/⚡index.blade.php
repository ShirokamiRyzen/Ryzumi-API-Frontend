<?php

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\UserIp;
use App\Models\BlacklistedIp;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Request;

new class extends Component {
    use WithPagination;

    public $newIpAddress = '';
    public $newIpLabel = '';

    // Edit Modal Properties
    public $editingIpId = null;
    public $editingIpAddress = '';
    public $editingLabel = '';
    public $showEditModal = false;

    public $searchQuery = '';

    protected $paginationTheme = 'tailwind';

    public function updatingSearchQuery()
    {
        $this->resetPage();
    }

    public function mount()
    {
        // Autofill current user IP for convenience
        $this->newIpAddress = request()->ip();
        if ($this->newIpAddress === '127.0.0.1' || $this->newIpAddress === '::1') {
            $this->newIpAddress = ''; // Don't prefill localhost
        }
    }

    public function addIp()
    {
        $user = auth()->user();
        $maxLimit = $user->getEffectiveMaxWhitelistIps();
        $currentCount = $user->ips()->count();

        if ($maxLimit <= 0) {
            session()->flash('error', __('You do not have an active plan. Please verify your email or purchase/upgrade a plan first.'));
            return;
        }

        if ($currentCount >= $maxLimit) {
            session()->flash('error', __('IP Whitelist limit reached. You can only whitelist up to :limit IP address(es) on your current plan.', ['limit' => $maxLimit]));
            return;
        }

        // Check if the IP is blacklisted
        $isBlacklisted = BlacklistedIp::where('ip_address', $this->newIpAddress)->exists();
        if ($isBlacklisted) {
            session()->flash('error', __('This IP address has been blacklisted and cannot be whitelisted.'));
            return;
        }

        $this->validate([
            'newIpAddress' => 'required|ip|unique:user_ips,ip_address',
            'newIpLabel' => 'nullable|string|max:100',
        ], [
            'newIpAddress.required' => __('Please enter an IP address.'),
            'newIpAddress.unique' => __('This IP address has already been whitelisted by another account.'),
            'newIpAddress.ip' => __('Please enter a valid IPv4 or IPv6 address.'),
        ]);

        $user->ips()->create([
            'ip_address' => $this->newIpAddress,
            'label' => $this->newIpLabel ?: __('Unnamed IP'),
            'cooldown_until' => now()->addHours(48),
        ]);

        // Clear IP Auth cache
        Cache::forget('ip_auth_' . str_replace(':', '_', $this->newIpAddress));

        session()->flash('success', __('IP address whitelisted successfully. A 48-hour cooldown is now active for this slot.'));

        $this->newIpAddress = '';
        $this->newIpLabel = '';
    }

    public function deleteIp($ipId)
    {
        $user = auth()->user();
        $ip = $user->ips()->find($ipId);
        if ($ip) {
            // Check if the IP is blacklisted
            $isBlacklisted = BlacklistedIp::where('ip_address', $ip->ip_address)->exists();
            if ($isBlacklisted) {
                session()->flash('error', __('This IP address is blacklisted and cannot be removed by users.'));
                return;
            }

            // Check cooldown for non-admin users
            if ($user->role != 1 && $ip->isOnCooldown()) {
                session()->flash('error', __('This IP slot is on cooldown. You cannot delete it until :time (:remaining left).', [
                    'time' => $ip->cooldown_until->format('d M Y, H:i'),
                    'remaining' => $ip->getRemainingCooldownForHumans()
                ]));
                return;
            }

            $ipAddress = $ip->ip_address;
            $ip->delete();
            // Clear IP Auth cache
            Cache::forget('ip_auth_' . str_replace(':', '_', $ipAddress));
            session()->flash('success', __('IP address removed successfully.'));
        }
    }

    public function startEdit($ipId)
    {
        $user = auth()->user();
        $ip = $user->ips()->find($ipId);
        if ($ip) {
            // Check if the IP is blacklisted
            $isBlacklisted = BlacklistedIp::where('ip_address', $ip->ip_address)->exists();
            if ($isBlacklisted) {
                session()->flash('error', __('This IP address is blacklisted and cannot be edited.'));
                return;
            }

            // Check cooldown for non-admin users
            if ($user->role != 1 && $ip->isOnCooldown()) {
                session()->flash('error', __('This IP slot is on cooldown. You cannot edit it until :time (:remaining left).', [
                    'time' => $ip->cooldown_until->format('d M Y, H:i'),
                    'remaining' => $ip->getRemainingCooldownForHumans()
                ]));
                return;
            }

            $this->editingIpId = $ipId;
            $this->editingIpAddress = $ip->ip_address;
            $this->editingLabel = $ip->label;
            $this->showEditModal = true;
        }
    }

    public function saveEdit()
    {
        $user = auth()->user();
        $ip = $user->ips()->find($this->editingIpId);
        if (!$ip) {
            $this->cancelEdit();
            return;
        }

        // Check cooldown for non-admin users
        if ($user->role != 1 && $ip->isOnCooldown()) {
            session()->flash('error', __('This IP slot is on cooldown. You cannot edit it until :time (:remaining left).', [
                'time' => $ip->cooldown_until->format('d M Y, H:i'),
                'remaining' => $ip->getRemainingCooldownForHumans()
            ]));
            $this->cancelEdit();
            return;
        }

        $this->validate([
            'editingIpAddress' => 'required|ip|unique:user_ips,ip_address,' . $ip->id,
            'editingLabel' => 'nullable|string|max:100',
        ], [
            'editingIpAddress.required' => __('Please enter an IP address.'),
            'editingIpAddress.unique' => __('This IP address has already been whitelisted by another account.'),
            'editingIpAddress.ip' => __('Please enter a valid IPv4 or IPv6 address.'),
        ]);

        // Check if the target IP is blacklisted
        if (BlacklistedIp::where('ip_address', $this->editingIpAddress)->exists()) {
            session()->flash('error', __('This IP address is blacklisted and cannot be whitelisted.'));
            return;
        }

        $oldIp = $ip->ip_address;
        $newIp = $this->editingIpAddress;

        $ip->update([
            'ip_address' => $newIp,
            'label' => $this->editingLabel ?: __('Unnamed IP'),
            'cooldown_until' => now()->addHours(48),
        ]);

        // Clear IP Auth cache for both old and new IP
        Cache::forget('ip_auth_' . str_replace(':', '_', $oldIp));
        Cache::forget('ip_auth_' . str_replace(':', '_', $newIp));

        session()->flash('success', __('IP address updated successfully. 48-hour cooldown period has been initiated for this slot.'));

        $this->cancelEdit();
    }

    public function cancelEdit()
    {
        $this->editingIpId = null;
        $this->editingIpAddress = '';
        $this->editingLabel = '';
        $this->showEditModal = false;
    }

    public function useCurrentIp()
    {
        $clientIp = request()->ip();
        if ($clientIp && $clientIp !== '127.0.0.1' && $clientIp !== '::1') {
            $this->newIpAddress = $clientIp;
            $this->newIpLabel = 'My Current Device';
        } else {
            session()->flash('error', __('Could not detect a public IP (currently on local/loopback environment).'));
        }
    }

    public function useCurrentIpForEdit()
    {
        $clientIp = request()->ip();
        if ($clientIp && $clientIp !== '127.0.0.1' && $clientIp !== '::1') {
            $this->editingIpAddress = $clientIp;
        } else {
            session()->flash('error', __('Could not detect a public IP (currently on local/loopback environment).'));
        }
    }
};
?>

<div class="space-y-6">
    @php
        $user = auth()->user();
        $isAdmin = $user->role == 1;
        $maxLimit = $user->getEffectiveMaxWhitelistIps();
        $currentCount = $user->ips()->count();
        $clientIp = request()->ip();

        // Query for Whitelisted IPs with Search and Pagination
        $query = $user->ips();
        if ($searchQuery) {
            $q = $searchQuery;
            $query->where(function($sub) use ($q) {
                $sub->where('ip_address', 'like', '%' . $q . '%')
                    ->orWhere('label', 'like', '%' . $q . '%');
            });
        }
        $ipsList = $query->paginate(10, ['*'], 'page', $this->getPage('page'));
    @endphp

    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-800 dark:text-white ">{{ __('IP Whitelist Manager') }}</h2>
            <p class="text-xs text-slate-400 mt-1">{{ __('Manage your authorized client IP addresses for API access.') }}</p>
        </div>

        <!-- IP Limits Indicator Card -->
        <div
            class="px-5 py-3 rounded-lg bg-rose-600/5 dark:bg-card border border-rose-500/10 dark:border-border flex items-center gap-4">
            <div>
                <span
                    class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">{{ __('MAX WHITELIST IP') }}</span>
                <span class="text-lg font-black text-slate-800 dark:text-white ">
                    {{ $currentCount }} <span class="text-xs text-slate-400 font-medium">/ {{ $maxLimit }} IP(s)</span>
                </span>
            </div>
            <!-- Progress Bar -->
            <div class="w-16 h-2 rounded-full bg-slate-100 dark:bg-muted/50 overflow-hidden">
                <div class="h-full bg-rose-600 rounded-full transition-all duration-300"
                    style="width: {{ $maxLimit > 0 ? min(($currentCount / $maxLimit) * 100, 100) : 0 }}%"></div>
            </div>
        </div>
    </div>

    <!-- Alert Notifications -->
    @if (session()->has('success'))
        <div class="hidden" wire:key="flash-ips-success-{{ \Illuminate\Support\Str::uuid() }}" x-data x-init="window.showToast(@js(__('Success!')), @js(session('success')), 'success')"></div>
    @endif

    @if (session()->has('error'))
        <div class="hidden" wire:key="flash-ips-error-{{ \Illuminate\Support\Str::uuid() }}" x-data x-init="window.showToast(@js(__('Error!')), @js(session('error')), 'error')"></div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <!-- Left Column: Form & FAQ -->
        <div class="space-y-6">
            <!-- Whitelist Form -->
            <div class="bg-white dark:bg-card border border-slate-200 dark:border-border p-6 rounded-lg shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider mb-2 ">
                    {{ __('Add IP Address') }}</h3>

                @if ($currentCount >= $maxLimit)
                    <div
                        class="p-4 rounded-lg bg-amber-50 dark:bg-amber-950/15 border border-amber-200 dark:border-amber-900/30 text-amber-700 dark:text-amber-400 text-xs leading-relaxed">
                        <i class="fas fa-info-circle mr-1"></i> {{ __('IP Whitelist limit reached. You can only whitelist up to') }} {{ $maxLimit }} {{ __('IP address(es) on your current plan.') }}
                    </div>
                @else
                    <form wire:submit.prevent="addIp" class="space-y-4">
                        <div class="space-y-1">
                            <label
                                class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">{{ __('IP ADDRESS') }}</label>
                            <div class="relative">
                                <input type="text" wire:model.defer="newIpAddress"
                                    class="w-full px-3 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                                    placeholder="e.g. 192.168.1.1">
                            </div>
                            @error('newIpAddress') <span
                            class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                        </div>

                        <div class="space-y-1">
                            <label
                                class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">{{ __('LABEL') }}</label>
                            <input type="text" wire:model.defer="newIpLabel"
                                class="w-full px-3 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                                placeholder="e.g. Production VPS, Home Network">
                            @error('newIpLabel') <span
                            class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                        </div>

                        <!-- Client Current IP helper block -->
                        <div
                            class="p-3 bg-slate-50 dark:bg-muted/10 rounded-lg flex justify-between items-center text-xs gap-3">
                            <div class="space-y-0.5">
                                <span
                                    class="text-[9px] text-slate-400 dark:text-slate-500 uppercase font-bold tracking-wider block">{{ __('IP ADDRESS') }}</span>
                                <code class="font-mono font-bold text-slate-700 dark:text-slate-300">{{ $clientIp }}</code>
                            </div>
                            @if ($clientIp && $clientIp !== '127.0.0.1' && $clientIp !== '::1')
                                <button type="button" wire:click="useCurrentIp"
                                    class="px-2.5 py-1.5 rounded-xl border border-slate-200 dark:border-border hover:bg-slate-100 dark:hover:bg-accent text-[10px] font-bold text-slate-600 dark:text-slate-300 transition-all cursor-pointer">
                                    {{ __('Detect My IP') }}
                                </button>
                            @endif
                        </div>

                        <button type="submit"
                            wire:loading.attr="disabled"
                            wire:target="addIp"
                            class="w-full py-2.5 rounded-xl bg-primary hover:bg-rose-700 dark:hover:bg-rose-500 text-white font-bold text-xs shadow-md shadow-pink-500/10 transition-all cursor-pointer flex items-center justify-center gap-2">
                            <span wire:loading.remove wire:target="addIp"><i class="fas fa-plus mr-1"></i> {{ __('Add IP Address') }}</span>
                            <span wire:loading wire:target="addIp"><i class="fas fa-spinner fa-spin mr-1"></i> {{ __('Processing...') }}</span>
                        </button>
                    </form>
                @endif
            </div>

            <!-- ASN Blocking FAQ -->
            <div
                class="bg-white dark:bg-card p-6 rounded-lg shadow-sm space-y-4 border border-slate-200 dark:border-border">
                <h3
                    class="text-xs font-bold text-rose-500 dark:text-rose-400 uppercase tracking-wider flex items-center gap-2 ">
                    <i class="fas fa-info-circle text-xs"></i> {{ __('ASN Blocking & Cooldown FAQ') }}
                </h3>
                <div class="space-y-3.5 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                    <div class="space-y-1">
                        <p class="font-extrabold text-slate-700 dark:text-slate-200">1. {{ __('How does IP cooldown work?') }}</p>
                        <p>{{ __('Whenever you edit an IP or add an IP to a slot, that slot enters a 48-hour cooldown. During cooldown, the slot cannot be edited or deleted. Each slot operates independently.') }}</p>
                    </div>
                    <div class="space-y-1">
                        <p class="font-extrabold text-slate-700 dark:text-slate-200">2. {{ __('What is ASN Blocking?') }}</p>
                        <p>{{ __('Autonomous System Number (ASN) blocking restricts access from entire hosting or VPS provider networks due to high abuse/spam rates.') }}</p>
                    </div>
                    <div class="space-y-1">
                        <p class="font-extrabold text-slate-700 dark:text-slate-200">3. {{ __('Why does my VPS IP get a 403 response?') }}</p>
                        <p>{{ __('Even if whitelisted, security filters will block requests if your IP belongs to a banned hosting ASN. Upgrading plans does not bypass ASN blocks.') }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- IP Whitelist List Table -->
        <div class="lg:col-span-2 bg-white dark:bg-card border border-slate-200 dark:border-border p-6 rounded-lg shadow-sm">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6 pb-4 border-b border-slate-100 dark:border-border">
                <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider ">
                    {{ __('Whitelisted IP Addresses') }}</h3>
                
                <!-- Search Input -->
                <div class="relative w-full sm:w-64">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <i class="fas fa-search text-xs"></i>
                    </span>
                    <input type="text" wire:model.live="searchQuery"
                        class="w-full pl-9 pr-4 py-1.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                        placeholder="{{ __('Search') }} IP, label...">
                </div>
            </div>

            <div class="overflow-x-auto border border-slate-100 dark:border-border/60 rounded-lg">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-muted/50 text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-border/60">
                        <tr class="text-[9px] font-bold uppercase tracking-widest">
                            <th class="py-3.5 px-4">{{ __('IP ADDRESS') }}</th>
                            <th class="py-3.5 px-4">{{ __('LABEL') }}</th>
                            <th class="py-3.5 px-4">{{ __('COOLDOWN STATUS') }}</th>
                            <th class="py-3.5 px-4">{{ __('WHITELISTED AT') }}</th>
                            <th class="py-3.5 px-4 text-right">{{ __('ACTIONS') }}</th>
                        </tr>
                    </thead>
                    <tbody wire:key="ips-tbody-page-{{ $this->getPage('page') }}" class="divide-y divide-slate-100 dark:divide-border text-xs page-transition">
                        @forelse ($ipsList as $ip)
                            @php
                                $isBlacklisted = BlacklistedIp::where('ip_address', $ip->ip_address)->exists();
                                $onCooldown = $ip->isOnCooldown();
                                $remainingCooldown = $ip->getRemainingCooldownForHumans();
                            @endphp
                            <tr wire:key="user-ip-row-{{ $ip->id }}" class="hover:bg-slate-50/50 dark:hover:bg-muted/40 transition-colors">
                                <td class="py-3.5 px-3">
                                    <code
                                        class="font-mono font-bold text-slate-700 dark:text-slate-200 bg-slate-50 dark:bg-muted/20 px-2 py-1 rounded-lg">
                                            {{ $ip->ip_address }}
                                        </code>
                                    @if ($ip->ip_address === $clientIp)
                                        <span
                                            class="ml-1.5 px-2 py-0.5 rounded text-[8px] font-bold bg-rose-500/10 dark:bg-rose-600/10 text-rose-600 dark:text-rose-400 border border-rose-500/25 dark:border-rose-500/30 uppercase">{{ __('Current Device') }}</span>
                                    @endif
                                    @if ($isBlacklisted)
                                        <span
                                            class="ml-1.5 px-2 py-0.5 rounded text-[8px] font-bold bg-rose-100 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-500/30 uppercase">{{ __('Blacklisted') }}</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3">
                                    <span class="text-slate-500 dark:text-slate-400 font-semibold">
                                        {{ $ip->label }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if ($onCooldown)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-[9px] font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20"
                                                data-tippy-content="<div class='text-left text-xs'><strong>{{ __('IP Slot Cooldown Active') }}</strong><br><span class='text-slate-300 text-[10px]'>{{ __('Ends at') }}: {{ $ip->cooldown_until ? $ip->cooldown_until->format('d M Y, H:i') : '' }}</span></div>">
                                                <i class="fas fa-hourglass-half text-[9px] animate-pulse"></i>
                                                <span>{{ $remainingCooldown }} {{ __('left') }}</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-[9px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20"
                                                data-tippy-content="<div class='text-left text-xs'><strong>{{ __('Ready') }}</strong><br><span class='text-slate-300 text-[10px]'>{{ __('This IP slot can be edited or deleted anytime.') }}</span></div>">
                                                <i class="fas fa-check-circle text-[9px]"></i>
                                                <span>{{ __('Ready') }}</span>
                                            </span>
                                        @endif

                                        <!-- Info button on the right of the badge (Hover tooltip + Click popup) -->
                                        <button type="button"
                                            onclick="window.showCooldownInfoModal()"
                                            data-tippy-content="<div class='text-left text-xs'><strong>{{ __('IP Slot Cooldown (48h)') }}</strong><br><span class='text-slate-300 text-[10px]'>{{ __('Click for detailed info & rules') }}</span></div>"
                                            class="w-4 h-4 rounded-full bg-slate-100 hover:bg-rose-500/10 dark:bg-muted dark:hover:bg-rose-600/10 text-slate-400 hover:text-rose-500 dark:hover:text-rose-400 border border-slate-200 dark:border-border inline-flex items-center justify-center text-[8px] transition-all cursor-pointer shadow-xs">
                                            <i class="fas fa-info"></i>
                                        </button>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3 text-slate-400">
                                    {{ $ip->created_at->format('d M Y, H:i') }}
                                </td>
                                <td class="py-3.5 px-3 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if ($isBlacklisted)
                                            <span class="text-[10px] text-rose-500 font-bold uppercase select-none"><i
                                                    class="fas fa-lock mr-1"></i>{{ __('Blocked') }}</span>
                                        @else
                                            <!-- Edit Button -->
                                            @if (!$isAdmin && $onCooldown)
                                                <button type="button" disabled
                                                    title="{{ __('Cooldown active: :remaining remaining until this slot can be edited.', ['remaining' => $remainingCooldown]) }}"
                                                    class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-muted/50 text-slate-400 dark:text-slate-600 border border-slate-200 dark:border-border cursor-not-allowed inline-flex items-center justify-center opacity-60">
                                                    <i class="fas fa-pen text-xs"></i>
                                                </button>
                                            @else
                                                <button wire:click="startEdit({{ $ip->id }})"
                                                    title="{{ __('Edit IP Address & Label') }}"
                                                    class="w-8 h-8 rounded-lg bg-rose-600/10 hover:bg-rose-600 text-rose-500 hover:text-white border border-rose-500/30 transition-all cursor-pointer inline-flex items-center justify-center">
                                                    <i class="fas fa-pen text-xs"></i>
                                                </button>
                                            @endif

                                            <!-- Delete Button -->
                                            @if (!$isAdmin && $onCooldown)
                                                <button type="button" disabled
                                                    title="{{ __('Cooldown active: :remaining remaining until this slot can be deleted.', ['remaining' => $remainingCooldown]) }}"
                                                    class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-muted/50 text-slate-400 dark:text-slate-600 border border-slate-200 dark:border-border cursor-not-allowed inline-flex items-center justify-center opacity-60">
                                                    <i class="fas fa-trash text-xs"></i>
                                                </button>
                                            @else
                                                <button @click="Swal.fire({
                                                        title: '{{ __('Remove IP Address?') }}',
                                                        text: '{{ __('Are you sure you want to remove this IP address from your whitelist?') }}',
                                                        icon: 'warning',
                                                        showCancelButton: true,
                                                        background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                                                        color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
                                                        confirmButtonColor: '#f43f5e',
                                                        cancelButtonColor: '#64748b',
                                                        confirmButtonText: '{{ __('Yes, remove IP') }}',
                                                        cancelButtonText: '{{ __('Cancel') }}'
                                                    }).then((result) => {
                                                        if (result.isConfirmed) {
                                                            $wire.deleteIp({{ $ip->id }});
                                                        }
                                                    })"
                                                    title="{{ __('Remove Whitelist') }}"
                                                    class="w-8 h-8 rounded-lg bg-rose-500/10 hover:bg-rose-500 text-rose-500 hover:text-white border border-rose-500/30 transition-all cursor-pointer inline-flex items-center justify-center">
                                                    <i class="fas fa-trash text-xs"></i>
                                                </button>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-400 dark:text-slate-600 italic">
                                    <i
                                        class="fas fa-shield-halved block text-xl text-slate-300 dark:text-slate-700 mb-2"></i>
                                    {{ __('No IP addresses whitelisted. Please add your client IP address to allow API requests.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="pt-4 border-t border-slate-100 dark:border-border mt-4">
                {{ $ipsList->links() }}
            </div>
        </div>
    </div>

    <!-- Edit IP Address Modal -->
    @if ($showEditModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <!-- Background overlay with blur -->
                <div wire:click="cancelEdit" class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <!-- Modal Dialog -->
                <div class="relative inline-block align-bottom bg-white dark:bg-card rounded-lg text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-200 dark:border-border p-6 space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-100 dark:border-border pb-4">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-rose-600/10 text-rose-500 flex items-center justify-center text-sm font-bold">
                                <i class="fas fa-pen"></i>
                            </div>
                            <h3 class="text-base font-extrabold text-slate-800 dark:text-white " id="modal-title">
                                {{ __('Edit Whitelisted IP') }}
                            </h3>
                        </div>
                        <button type="button" wire:click="cancelEdit" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors">
                            <i class="fas fa-times text-sm"></i>
                        </button>
                    </div>

                    <form wire:submit.prevent="saveEdit" class="space-y-4">
                        <!-- IP Address Field -->
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">
                                {{ __('IP ADDRESS') }}
                            </label>
                            <div class="relative">
                                <input type="text" wire:model.defer="editingIpAddress"
                                    class="w-full px-3 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                                    placeholder="e.g. 192.168.1.1">
                            </div>
                            @error('editingIpAddress') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                        </div>

                        <!-- Current Device Detect Helper inside Modal -->
                        <div class="p-3 bg-slate-50 dark:bg-muted/10 rounded-lg flex justify-between items-center text-xs gap-3">
                            <div class="space-y-0.5">
                                <span class="text-[9px] text-slate-400 dark:text-slate-500 uppercase font-bold tracking-wider block">{{ __('CURRENT DEVICE IP') }}</span>
                                <code class="font-mono font-bold text-slate-700 dark:text-slate-300">{{ $clientIp }}</code>
                            </div>
                            @if ($clientIp && $clientIp !== '127.0.0.1' && $clientIp !== '::1')
                                <button type="button" wire:click="useCurrentIpForEdit"
                                    class="px-2.5 py-1.5 rounded-xl border border-slate-200 dark:border-border hover:bg-slate-100 dark:hover:bg-accent text-[10px] font-bold text-slate-600 dark:text-slate-300 transition-all cursor-pointer">
                                    {{ __('Use Current IP') }}
                                </button>
                            @endif
                        </div>

                        <!-- Label Field -->
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">
                                {{ __('LABEL') }}
                            </label>
                            <input type="text" wire:model.defer="editingLabel"
                                class="w-full px-3 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                                placeholder="e.g. Production VPS, Home Network">
                            @error('editingLabel') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                        </div>

                        <!-- Cooldown Notice Box -->
                        <div class="p-3.5 rounded-lg bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-900/30 text-amber-700 dark:text-amber-400 text-xs flex items-start gap-2.5">
                            <i class="fas fa-clock text-sm mt-0.5 flex-shrink-0 text-amber-500"></i>
                            <div class="space-y-0.5 text-[11px] leading-relaxed">
                                <strong class="font-bold text-amber-800 dark:text-amber-300">{{ __('48-Hour Cooldown Notice') }}:</strong>
                                <p>{{ __('Saving changes to this IP address will lock this slot for 48 hours. During cooldown, you cannot edit or delete this slot again.') }}</p>
                            </div>
                        </div>

                        <!-- Modal Buttons -->
                        <div class="flex items-center justify-end gap-2.5 pt-2">
                            <button type="button" wire:click="cancelEdit"
                                class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-border text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-accent/50 text-xs font-bold transition-all cursor-pointer">
                                {{ __('Cancel') }}
                            </button>
                            <button type="submit"
                                wire:loading.attr="disabled"
                                wire:target="saveEdit"
                                class="px-5 py-2.5 rounded-xl bg-primary hover:bg-rose-700 dark:hover:bg-rose-500 text-white text-xs font-bold shadow-md shadow-pink-500/10 transition-all cursor-pointer flex items-center gap-1.5">
                                <span wire:loading.remove wire:target="saveEdit"><i class="fas fa-save mr-1"></i> {{ __('Save Changes') }}</span>
                                <span wire:loading wire:target="saveEdit"><i class="fas fa-spinner fa-spin mr-1"></i> {{ __('Saving...') }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>