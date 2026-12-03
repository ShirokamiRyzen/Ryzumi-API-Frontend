<?php

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\UserIp;
use App\Models\User;
use App\Models\BlacklistedIp;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

new class extends Component {
    use WithPagination;

    // Tabs
    public $activeTab = 'whitelist';

    // Assign IP Form
    public $assignIp = '';
    public $assignLabel = '';
    public $assignUserId = '';
    public $userSearchQuery = '';
    public $showUserDropdown = false;

    // Blacklist IP Form
    public $blacklistIp = '';
    public $blacklistReason = '';

    // Admin Edit IP Modal
    public $editingIpId = null;
    public $editingIpAddress = '';
    public $editingLabel = '';
    public $editingUsername = '';
    public $showEditModal = false;

    // Search Query
    public $searchQuery = '';

    protected $paginationTheme = 'tailwind';

    public function updatingSearchQuery()
    {
        $this->resetPage();
    }

    public function setTab($tab)
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    public function selectUser($userId, $username, $email)
    {
        $this->assignUserId = $userId;
        $this->userSearchQuery = $username . ' (' . $email . ')';
        $this->showUserDropdown = false;
    }

    public function updatedUserSearchQuery()
    {
        $this->assignUserId = ''; // Reset chosen user if they type
        $this->showUserDropdown = true;
    }

    public function assignUserIp()
    {
        $this->validate([
            'assignIp' => 'required|ip|unique:user_ips,ip_address',
            'assignLabel' => 'nullable|string|max:100',
            'assignUserId' => 'required|exists:users,id',
        ], [
            'assignIp.required' => 'Please enter an IP address.',
            'assignIp.ip' => 'Please enter a valid IP address.',
            'assignIp.unique' => 'This IP address has already been whitelisted by a user.',
            'assignUserId.required' => 'Please select a valid user.',
        ]);

        // Verify blacklist status
        if (BlacklistedIp::where('ip_address', $this->assignIp)->exists()) {
            session()->flash('assign_error', 'This IP address is blacklisted. Remove it from the blacklist first.');
            return;
        }

        $user = User::find($this->assignUserId);
        $user->ips()->create([
            'ip_address' => $this->assignIp,
            'label' => $this->assignLabel ?: 'Admin Assigned',
            'cooldown_until' => now()->addHours(48),
        ]);

        // Flush auth cache
        Cache::forget('ip_auth_' . str_replace(':', '_', $this->assignIp));

        session()->flash('assign_success', 'IP successfully assigned to user ' . $user->username . ' with 48h cooldown.');

        $this->assignIp = '';
        $this->assignLabel = '';
        $this->assignUserId = '';
        $this->userSearchQuery = '';
        $this->showUserDropdown = false;
    }

    public function startEdit($ipId)
    {
        $ip = UserIp::with('user')->find($ipId);
        if ($ip) {
            $this->editingIpId = $ip->id;
            $this->editingIpAddress = $ip->ip_address;
            $this->editingLabel = $ip->label;
            $this->editingUsername = $ip->user ? $ip->user->username : 'Unknown';
            $this->showEditModal = true;
        }
    }

    public function saveEdit()
    {
        $ip = UserIp::find($this->editingIpId);
        if (!$ip) {
            $this->cancelEdit();
            return;
        }

        $this->validate([
            'editingIpAddress' => 'required|ip|unique:user_ips,ip_address,' . $ip->id,
            'editingLabel' => 'nullable|string|max:100',
        ], [
            'editingIpAddress.required' => 'Please enter an IP address.',
            'editingIpAddress.ip' => 'Please enter a valid IP address.',
            'editingIpAddress.unique' => 'This IP address is already used by another account.',
        ]);

        if (BlacklistedIp::where('ip_address', $this->editingIpAddress)->exists()) {
            session()->flash('list_error', 'This IP address is blacklisted.');
            return;
        }

        $oldIp = $ip->ip_address;
        $newIp = $this->editingIpAddress;

        $ip->update([
            'ip_address' => $newIp,
            'label' => $this->editingLabel ?: 'Admin Updated',
            'cooldown_until' => now()->addHours(48), // Reset cooldown to 48 hours upon admin edit
        ]);

        Cache::forget('ip_auth_' . str_replace(':', '_', $oldIp));
        Cache::forget('ip_auth_' . str_replace(':', '_', $newIp));

        session()->flash('list_success', 'Whitelisted IP updated successfully. User cooldown reset to 48 hours.');

        $this->cancelEdit();
    }

    public function cancelEdit()
    {
        $this->editingIpId = null;
        $this->editingIpAddress = '';
        $this->editingLabel = '';
        $this->editingUsername = '';
        $this->showEditModal = false;
    }

    public function addBlacklist()
    {
        $this->validate([
            'blacklistIp' => 'required|ip',
            'blacklistReason' => 'nullable|string|max:255',
        ], [
            'blacklistIp.required' => 'Please enter an IP address.',
            'blacklistIp.ip' => 'Please enter a valid IP address.',
        ]);

        if (BlacklistedIp::where('ip_address', $this->blacklistIp)->exists()) {
            session()->flash('blacklist_error', 'This IP address is already blacklisted.');
            return;
        }

        // Add blacklist
        BlacklistedIp::create([
            'ip_address' => $this->blacklistIp,
            'reason' => $this->blacklistReason ?: 'Terms of Service violations',
        ]);

        // Flush cache
        Cache::forget('ip_blacklisted_' . str_replace(':', '_', $this->blacklistIp));
        Cache::forget('ip_auth_' . str_replace(':', '_', $this->blacklistIp));

        session()->flash('blacklist_success', 'IP address successfully blacklisted.');

        $this->blacklistIp = '';
        $this->blacklistReason = '';
    }

    public function removeBlacklist($ipAddress)
    {
        BlacklistedIp::where('ip_address', $ipAddress)->delete();
        Cache::forget('ip_blacklisted_' . str_replace(':', '_', $ipAddress));
        Cache::forget('ip_auth_' . str_replace(':', '_', $ipAddress));
        session()->flash('list_success', 'IP address removed from blacklist.');
    }

    public function blacklistExistingIp($ipAddress)
    {
        if (!BlacklistedIp::where('ip_address', $ipAddress)->exists()) {
            BlacklistedIp::create([
                'ip_address' => $ipAddress,
                'reason' => 'Blacklisted by administrator',
            ]);
            Cache::forget('ip_blacklisted_' . str_replace(':', '_', $ipAddress));
            Cache::forget('ip_auth_' . str_replace(':', '_', $ipAddress));
            session()->flash('list_success', 'Whitelisted IP address is now blacklisted.');
        }
    }

    public function deleteUserIp($ipId)
    {
        $ip = UserIp::find($ipId);
        if ($ip) {
            $ipAddress = $ip->ip_address;
            $ip->delete();
            Cache::forget('ip_auth_' . str_replace(':', '_', $ipAddress));
            session()->flash('list_success', 'Whitelisted IP removed from database.');
        }
    }
};
?>

<div class="max-w-7xl mx-auto space-y-8">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-extrabold text-slate-800 dark:text-white ">{{ __('IP User Manager') }}</h2>
            <p class="text-xs text-slate-400 mt-1">{{ __('Manage all whitelisted client IPs, edit slot entries, and control system blacklists globally.') }}</p>
        </div>
    </div>

    <!-- Forms grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Assign IP Form -->
        <div class="bg-white dark:bg-card border border-slate-200 dark:border-border p-6 rounded-lg shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider mb-2 ">
                {{ __('ASSIGN IP TO USER ACCOUNT') }}
            </h3>

            @if (session()->has('assign_success'))
                <div class="hidden" wire:key="flash-assign-success-{{ \Illuminate\Support\Str::uuid() }}" x-data x-init="window.showToast(@js(__('Success!')), @js(session('assign_success')), 'success')"></div>
            @endif
            @if (session()->has('assign_error'))
                <div class="hidden" wire:key="flash-assign-error-{{ \Illuminate\Support\Str::uuid() }}" x-data x-init="window.showToast(@js(__('Error!')), @js(session('assign_error')), 'error')"></div>
            @endif

            <form wire:submit.prevent="assignUserIp" class="space-y-3">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label
                            class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">{{ __('IP ADDRESS') }}</label>
                        <input type="text" wire:model.defer="assignIp"
                            class="w-full px-3 py-2 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                            placeholder="e.g. 192.168.1.1">
                        @error('assignIp') <span
                        class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                    </div>
                    <div class="space-y-1">
                        <label
                            class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">{{ __('LABEL') }}</label>
                        <input type="text" wire:model.defer="assignLabel"
                            class="w-full px-3 py-2 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                            placeholder="e.g. Office VPS">
                        @error('assignLabel') <span
                        class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="space-y-1 relative">
                    <label
                        class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">{{ __('ASSIGN USER ACCOUNT') }}</label>
                    <div class="relative">
                        <input type="text" wire:model.live="userSearchQuery"
                            class="w-full px-3 py-2 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                            placeholder="{{ __('Type Username, Email, or User ID...') }}" autocomplete="off">
                        @if ($assignUserId)
                            <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-emerald-500">
                                <i class="fas fa-check-circle text-sm"></i>
                            </span>
                        @endif
                    </div>
                    @error('assignUserId') <span
                    class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror

                    <!-- Dropdown Results -->
                    @if ($showUserDropdown && strlen($userSearchQuery) > 0)
                        @php
                            $search = $userSearchQuery;
                            $users = User::where('id', 'like', $search . '%')
                                ->orWhere('username', 'like', '%' . $search . '%')
                                ->orWhere('email', 'like', '%' . $search . '%')
                                ->limit(5)
                                ->get();
                        @endphp
                        @if ($users->count() > 0)
                            <div
                                class="absolute z-50 left-0 right-0 mt-1 bg-white dark:bg-muted/60 border border-slate-200 dark:border-border rounded-xl shadow-xl max-h-48 overflow-y-auto divide-y divide-slate-100 dark:divide-border">
                                @foreach ($users as $u)
                                    <button type="button"
                                        wire:click="selectUser({{ $u->id }}, '{{ $u->username }}', '{{ $u->email }}')"
                                        class="w-full text-left px-4 py-2.5 hover:bg-slate-50 dark:hover:bg-accent/50 text-xs flex flex-col gap-0.5 text-slate-700 dark:text-slate-200 transition-colors cursor-pointer">
                                        <span class="font-bold">{{ $u->username }} <span
                                                class="text-[9px] text-slate-400 font-normal ml-1">#{{ $u->id }}</span></span>
                                        <span class="text-[10px] text-slate-400">{{ $u->email }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @else
                            <div
                                class="absolute z-50 left-0 right-0 mt-1 bg-white dark:bg-muted/60 border border-slate-200 dark:border-border rounded-xl shadow-xl p-3 text-xs text-slate-400 italic">
                                No users found matching "{{ $userSearchQuery }}".
                            </div>
                        @endif
                    @endif
                </div>

                <button type="submit"
                    class="px-4 py-2 rounded-xl bg-primary hover:bg-rose-700 dark:hover:bg-rose-500 text-white font-bold text-xs shadow-md shadow-pink-500/10 transition-all cursor-pointer">
                    {{ __('Assign and Whitelist') }}
                </button>
            </form>
        </div>

        <!-- Direct Blacklist Form -->
        <div class="bg-white dark:bg-card border border-slate-200 dark:border-border p-6 rounded-lg shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider mb-2 ">
                {{ __('DIRECTLY BLACKLIST IP ADDRESS') }}
            </h3>

            @if (session()->has('blacklist_success'))
                <div class="hidden" wire:key="flash-blacklist-success-{{ \Illuminate\Support\Str::uuid() }}" x-data x-init="window.showToast(@js(__('Success!')), @js(session('blacklist_success')), 'success')"></div>
            @endif
            @if (session()->has('blacklist_error'))
                <div class="hidden" wire:key="flash-blacklist-error-{{ \Illuminate\Support\Str::uuid() }}" x-data x-init="window.showToast(@js(__('Error!')), @js(session('blacklist_error')), 'error')"></div>
            @endif

            <form wire:submit.prevent="addBlacklist" class="space-y-3">
                <div class="space-y-1">
                    <label
                        class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">{{ __('IP ADDRESS') }}</label>
                    <input type="text" wire:model.defer="blacklistIp"
                        class="w-full px-3 py-2 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                        placeholder="e.g. 182.253.11.12">
                    @error('blacklistIp') <span
                    class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-1">
                    <label
                        class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">{{ __('REASON FOR BLACKLIST') }}</label>
                    <input type="text" wire:model.defer="blacklistReason"
                        class="w-full px-3 py-2 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                        placeholder="e.g. Spamming AI endpoints, NSFW generator loops">
                    @error('blacklistReason') <span
                    class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <button type="submit"
                    class="px-4 py-2 rounded-xl bg-rose-500 hover:bg-rose-600 text-white font-bold text-xs shadow-md shadow-rose-500/10 transition-all cursor-pointer">
                    {{ __('Blacklist IP Address') }}
                </button>
            </form>
        </div>
    </div>

    <!-- IP Lists Tabbed panel -->
    <div class="bg-white dark:bg-card border border-slate-200 dark:border-border rounded-lg shadow-sm overflow-hidden p-6 md:p-8 space-y-6">
        <!-- Notification list alert -->
        @if (session()->has('list_success'))
            <div class="hidden" wire:key="flash-list-success-{{ \Illuminate\Support\Str::uuid() }}" x-data x-init="window.showToast(@js(__('Success!')), @js(session('list_success')), 'success')"></div>
        @endif
        @if (session()->has('list_error'))
            <div class="hidden" wire:key="flash-list-error-{{ \Illuminate\Support\Str::uuid() }}" x-data x-init="window.showToast(@js(__('Error!')), @js(session('list_error')), 'error')"></div>
        @endif

        <!-- Tab & Search line -->
        <div
            class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-100 dark:border-border pb-4">
            <!-- Tabs -->
            <div class="flex gap-2">
                <button wire:click="setTab('whitelist')"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer {{ $activeTab === 'whitelist' ? 'bg-rose-600 text-white shadow-md shadow-pink-500/10' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200' }}">
                    <i class="fas fa-shield-halved mr-1.5"></i> {{ __('Whitelists') }}
                </button>
                <button wire:click="setTab('blacklist')"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer {{ $activeTab === 'blacklist' ? 'bg-rose-500 text-white shadow-md shadow-rose-500/10' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200' }}">
                    <i class="fas fa-ban mr-1.5"></i> {{ __('Blacklists') }}
                </button>
            </div>

            <!-- Search input -->
            <div class="relative w-full md:w-64">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <i class="fas fa-search text-xs"></i>
                </span>
                <input type="text" wire:model.live="searchQuery"
                    class="w-full pl-9 pr-4 py-1.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                    placeholder="{{ __('Search IP, label, user...') }}">
            </div>
        </div>

        <!-- Tab contents -->
        @if ($activeTab === 'whitelist')
            <!-- Whitelisted User IPs Table -->
            <div class="overflow-x-auto border border-slate-100 dark:border-border/60 rounded-lg">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-muted/50 text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-border/60">
                        <tr class="text-[9px] font-bold uppercase tracking-widest">
                            <th class="py-3.5 px-4">{{ __('IP ADDRESS') }}</th>
                            <th class="py-3.5 px-4">{{ __('LABEL') }}</th>
                            <th class="py-3.5 px-4">{{ __('ASSIGNED USER') }}</th>
                            <th class="py-3.5 px-4">{{ __('COOLDOWN STATUS') }}</th>
                            <th class="py-3.5 px-4">{{ __('WHITELISTED AT') }}</th>
                            <th class="py-3.5 px-4 text-right">{{ __('ACTIONS') }}</th>
                        </tr>
                    </thead>
                    <tbody wire:key="whitelist-tbody-page-{{ $this->getPage('whitelistPage') }}" class="divide-y divide-slate-100 dark:divide-border text-xs page-transition">
                        @php
                            $query = UserIp::with('user');
                            if ($searchQuery) {
                                $q = $searchQuery;
                                $query->where(function ($sub) use ($q) {
                                    $sub->where('ip_address', 'like', '%' . $q . '%')
                                        ->orWhere('label', 'like', '%' . $q . '%')
                                        ->orWhereHas('user', function ($userQuery) use ($q) {
                                            $userQuery->where('username', 'like', '%' . $q . '%')
                                                ->orWhere('email', 'like', '%' . $q . '%');
                                        });
                                });
                            }
                            $whitelists = $query->paginate(10, ['*'], 'whitelistPage', $this->getPage('whitelistPage'));
                        @endphp
                        @forelse ($whitelists as $ip)
                            @php
                                $isBlacklisted = BlacklistedIp::where('ip_address', $ip->ip_address)->exists();
                                $onCooldown = $ip->isOnCooldown();
                                $remainingCooldown = $ip->getRemainingCooldownForHumans();
                            @endphp
                            <tr wire:key="whitelist-row-{{ $ip->id }}" class="hover:bg-slate-50/50 dark:hover:bg-muted/40 transition-colors">
                                <td class="py-3.5 px-3">
                                    <code
                                        class="font-mono font-bold text-slate-700 dark:text-slate-200 bg-slate-50 dark:bg-muted/20 px-2 py-1 rounded-lg">
                                                {{ $ip->ip_address }}
                                            </code>
                                    @if ($isBlacklisted)
                                        <span
                                            class="ml-1.5 px-2 py-0.5 rounded text-[8px] font-bold bg-rose-100 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-500/30 uppercase">Blacklisted</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 text-slate-500 dark:text-slate-400 font-semibold">
                                    {{ $ip->label }}
                                </td>
                                <td class="py-3.5 px-3">
                                    @if ($ip->user)
                                        <div class="flex flex-col">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-bold text-slate-700 dark:text-slate-200">{{ $ip->user->username }}</span>
                                                @if ($ip->user->is_suspended)
                                                    <span class="px-1.5 py-0.5 rounded text-[8px] font-bold bg-rose-100 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-500/30 uppercase tracking-wider">{{ __('SUSPENDED') }}</span>
                                                @endif
                                            </div>
                                            <span class="text-[10px] text-slate-400">{{ $ip->user->email }}</span>
                                        </div>
                                    @else
                                        <span class="italic text-slate-400">Unknown Account</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if ($onCooldown)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-[9px] font-bold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20"
                                                data-tippy-content="<div class='text-left text-xs'><strong>IP Slot Cooldown Active</strong><br><span class='text-slate-300 text-[10px]'>Ends at: {{ $ip->cooldown_until ? $ip->cooldown_until->format('d M Y, H:i') : '' }}</span></div>">
                                                <i class="fas fa-hourglass-half text-[9px] animate-pulse"></i>
                                                <span>{{ $remainingCooldown }} left</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-[9px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20"
                                                data-tippy-content="<div class='text-left text-xs'><strong>Ready</strong><br><span class='text-slate-300 text-[10px]'>Slot is ready for modifications.</span></div>">
                                                <i class="fas fa-check-circle text-[9px]"></i>
                                                <span>Ready</span>
                                            </span>
                                        @endif

                                        <!-- Info button on the right of the badge (Hover tooltip + Click popup) -->
                                        <button type="button"
                                            onclick="window.showCooldownInfoModal()"
                                            data-tippy-content="<div class='text-left text-xs'><strong>IP Slot Cooldown (48h)</strong><br><span class='text-slate-300 text-[10px]'>Click for detailed info & rules</span></div>"
                                            class="w-4 h-4 rounded-full bg-slate-100 hover:bg-rose-500/10 dark:bg-muted dark:hover:bg-rose-600/10 text-slate-400 hover:text-rose-500 dark:hover:text-rose-400 border border-slate-200 dark:border-border inline-flex items-center justify-center text-[8px] transition-all cursor-pointer shadow-xs">
                                            <i class="fas fa-info"></i>
                                        </button>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3 text-slate-400">
                                    {{ $ip->created_at->format('d M Y, H:i') }}
                                </td>
                                <td class="py-3.5 px-3 text-right">
                                    <div class="flex justify-end gap-1.5">
                                        <!-- Edit IP button (Admin bypasses cooldown) -->
                                        <button wire:click="startEdit({{ $ip->id }})"
                                            title="Edit IP & Label"
                                            class="w-8 h-8 rounded-lg bg-rose-600/10 hover:bg-rose-600 text-rose-500 hover:text-white border border-rose-500/30 transition-all cursor-pointer inline-flex items-center justify-center">
                                            <i class="fas fa-pen text-xs"></i>
                                        </button>

                                        @if (!$isBlacklisted)
                                            <button @click="Swal.fire({
                                                    title: 'Blacklist IP Address?',
                                                    text: 'Are you sure you want to add this IP address to the blacklist?',
                                                    icon: 'warning',
                                                    showCancelButton: true,
                                                    background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                                                    color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
                                                    confirmButtonColor: '#f97316',
                                                    cancelButtonColor: '#64748b',
                                                    confirmButtonText: 'Yes, blacklist IP'
                                                }).then((result) => {
                                                    if (result.isConfirmed) {
                                                        $wire.blacklistExistingIp('{{ $ip->ip_address }}');
                                                    }
                                                })"
                                                title="Blacklist IP"
                                                class="w-8 h-8 rounded-lg bg-orange-500/10 hover:bg-orange-500 text-orange-500 hover:text-white border border-orange-500/30 transition-all cursor-pointer inline-flex items-center justify-center">
                                                <i class="fas fa-ban text-xs"></i>
                                            </button>
                                        @else
                                            <button @click="Swal.fire({
                                                    title: 'Unblacklist IP?',
                                                    text: 'Are you sure you want to remove this IP address from the blacklist?',
                                                    icon: 'question',
                                                    showCancelButton: true,
                                                    background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                                                    color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
                                                    confirmButtonColor: '#10b981',
                                                    cancelButtonColor: '#64748b',
                                                    confirmButtonText: 'Yes, unblacklist'
                                                }).then((result) => {
                                                    if (result.isConfirmed) {
                                                        $wire.removeBlacklist('{{ $ip->ip_address }}');
                                                    }
                                                })"
                                                title="Remove from Blacklist"
                                                class="w-8 h-8 rounded-lg bg-emerald-500/10 hover:bg-emerald-500 text-emerald-500 hover:text-white border border-emerald-500/30 transition-all cursor-pointer inline-flex items-center justify-center">
                                                <i class="fas fa-unlock text-xs"></i>
                                            </button>
                                        @endif
                                        <button @click="Swal.fire({
                                                title: 'Remove IP Whitelist?',
                                                text: 'Are you sure you want to remove this IP address from the user\'s whitelist?',
                                                icon: 'warning',
                                                showCancelButton: true,
                                                background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                                                color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
                                                confirmButtonColor: '#f43f5e',
                                                cancelButtonColor: '#64748b',
                                                confirmButtonText: 'Yes, remove IP'
                                            }).then((result) => {
                                                if (result.isConfirmed) {
                                                    $wire.deleteUserIp({{ $ip->id }});
                                                }
                                            })"
                                            title="Delete Whitelist"
                                            class="w-8 h-8 rounded-lg bg-rose-500/10 hover:bg-rose-500 text-rose-500 hover:text-white border border-rose-500/30 transition-all cursor-pointer inline-flex items-center justify-center">
                                            <i class="fas fa-trash text-xs"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400 dark:text-slate-600 italic">
                                    No whitelisted user IPs found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="pt-4 border-t border-slate-100 dark:border-border">
                {{ $whitelists->links() }}
            </div>

        @else

            <!-- Blacklisted IPs Table -->
            <div class="overflow-x-auto border border-slate-100 dark:border-border/60 rounded-lg">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-muted/50 text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-border/60">
                        <tr class="text-[9px] font-bold uppercase tracking-widest">
                            <th class="py-3.5 px-4">IP Address</th>
                            <th class="py-3.5 px-4">Blacklist Reason</th>
                            <th class="py-3.5 px-4">Blacklisted At</th>
                            <th class="py-3.5 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody wire:key="blacklist-tbody-page-{{ $this->getPage('blacklistPage') }}" class="divide-y divide-slate-100 dark:divide-border text-xs page-transition">
                        @php
                            $query = BlacklistedIp::query();
                            if ($searchQuery) {
                                $query->where('ip_address', 'like', '%' . $searchQuery . '%')
                                    ->orWhere('reason', 'like', '%' . $searchQuery . '%');
                            }
                            $blacklists = $query->paginate(10, ['*'], 'blacklistPage', $this->getPage('blacklistPage'));
                        @endphp
                        @forelse ($blacklists as $b)
                            <tr wire:key="blacklist-row-{{ $b->id }}" class="hover:bg-slate-50/50 dark:hover:bg-muted/40 transition-colors">
                                <td class="py-3.5 px-3">
                                    <code
                                        class="font-mono font-bold text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-500/10 px-2 py-1 rounded-lg">
                                                {{ $b->ip_address }}
                                            </code>
                                </td>
                                <td class="py-3.5 px-3 text-slate-500 dark:text-slate-400 font-semibold">
                                    {{ $b->reason }}
                                </td>
                                <td class="py-3.5 px-3 text-slate-400">
                                    {{ $b->created_at->format('d M Y, H:i') }}
                                </td>
                                <td class="py-3.5 px-3 text-right">
                                    <button @click="Swal.fire({
                                            title: 'Unblacklist IP?',
                                            text: 'Are you sure you want to remove this IP address from the blacklist?',
                                            icon: 'question',
                                            showCancelButton: true,
                                            background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                                            color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
                                            confirmButtonColor: '#10b981',
                                            cancelButtonColor: '#64748b',
                                            confirmButtonText: 'Yes, unblacklist'
                                        }).then((result) => {
                                            if (result.isConfirmed) {
                                                $wire.removeBlacklist('{{ $b->ip_address }}');
                                            }
                                        })"
                                        title="Unblacklist IP"
                                        class="w-8 h-8 rounded-lg bg-emerald-500/10 hover:bg-emerald-500 text-emerald-500 hover:text-white border border-emerald-500/30 transition-all cursor-pointer inline-flex items-center justify-center">
                                        <i class="fas fa-unlock text-xs"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-slate-400 dark:text-slate-600 italic">
                                    No blacklisted IP addresses found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="pt-4 border-t border-slate-100 dark:border-border">
                {{ $blacklists->links() }}
            </div>
        @endif
    </div>

    <!-- Admin Edit IP Modal -->
    @if ($showEditModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div wire:click="cancelEdit" class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="relative inline-block align-bottom bg-white dark:bg-card rounded-lg text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-200 dark:border-border p-6 space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-100 dark:border-border pb-4">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-rose-600/10 text-rose-500 flex items-center justify-center text-sm font-bold">
                                <i class="fas fa-pen"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-extrabold text-slate-800 dark:text-white " id="modal-title">
                                    Edit Whitelisted IP (Admin)
                                </h3>
                                <p class="text-[11px] text-slate-400">User: <strong class="text-rose-500">{{ $editingUsername }}</strong></p>
                            </div>
                        </div>
                        <button type="button" wire:click="cancelEdit" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors">
                            <i class="fas fa-times text-sm"></i>
                        </button>
                    </div>

                    <form wire:submit.prevent="saveEdit" class="space-y-4">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">
                                IP ADDRESS
                            </label>
                            <input type="text" wire:model.defer="editingIpAddress"
                                class="w-full px-3 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                                placeholder="e.g. 192.168.1.1">
                            @error('editingIpAddress') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                        </div>

                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">
                                LABEL
                            </label>
                            <input type="text" wire:model.defer="editingLabel"
                                class="w-full px-3 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                                placeholder="e.g. Production VPS, Office IP">
                            @error('editingLabel') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                        </div>

                        <div class="p-3.5 rounded-lg bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-900/30 text-amber-700 dark:text-amber-400 text-xs flex items-start gap-2.5">
                            <i class="fas fa-info-circle text-sm mt-0.5 flex-shrink-0 text-amber-500"></i>
                            <div class="space-y-0.5 text-[11px] leading-relaxed">
                                <strong class="font-bold text-amber-800 dark:text-amber-300">Admin Override Notice:</strong>
                                <p>Saving changes will immediately update the IP address and reset the user's 48-hour cooldown period for this slot.</p>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2.5 pt-2">
                            <button type="button" wire:click="cancelEdit"
                                class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-border text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-accent/50 text-xs font-bold transition-all cursor-pointer">
                                Cancel
                            </button>
                            <button type="submit"
                                wire:loading.attr="disabled"
                                wire:target="saveEdit"
                                class="px-5 py-2.5 rounded-xl bg-primary hover:bg-rose-700 dark:hover:bg-rose-500 text-white text-xs font-bold shadow-md shadow-pink-500/10 transition-all cursor-pointer flex items-center gap-1.5">
                                <span wire:loading.remove wire:target="saveEdit"><i class="fas fa-save mr-1"></i> Save Changes</span>
                                <span wire:loading wire:target="saveEdit"><i class="fas fa-spinner fa-spin mr-1"></i> Saving...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>