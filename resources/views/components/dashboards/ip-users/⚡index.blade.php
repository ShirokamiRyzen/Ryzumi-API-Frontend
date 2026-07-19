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
        ]);

        // Flush auth cache
        Cache::forget('ip_auth_' . str_replace(':', '_', $this->assignIp));

        session()->flash('assign_success', 'IP successfully assigned to user ' . $user->username);

        $this->assignIp = '';
        $this->assignLabel = '';
        $this->assignUserId = '';
        $this->userSearchQuery = '';
        $this->showUserDropdown = false;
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
            <h2 class="text-2xl font-extrabold text-slate-800 dark:text-white font-cute">IP User Manager</h2>
            <p class="text-xs text-slate-400 mt-1">Manage all whitelisted client IPs and control system blacklists
                globally.</p>
        </div>
    </div>

    <!-- Forms grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Assign IP Form -->
        <div class="bg-white dark:bg-[#181a24] border border-slate-200 dark:border-[#202230] p-6 rounded-3xl shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider mb-2 font-cute">
                Assign IP to User Account
            </h3>

            @if (session()->has('assign_success'))
                <div x-data x-init="Swal.fire({
                    title: 'Success!',
                    text: '{{ session('assign_success') }}',
                    icon: 'success',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true,
                    background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                    color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a'
                })"></div>
            @endif
            @if (session()->has('assign_error'))
                <div x-data x-init="Swal.fire({
                    title: 'Error!',
                    text: '{{ session('assign_error') }}',
                    icon: 'error',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true,
                    background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                    color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a'
                })"></div>
            @endif

            <form wire:submit.prevent="assignUserIp" class="space-y-3">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label
                            class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">IP
                            Address</label>
                        <input type="text" wire:model.defer="assignIp"
                            class="w-full px-3 py-2 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                            placeholder="e.g. 192.168.1.1">
                        @error('assignIp') <span
                        class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                    </div>
                    <div class="space-y-1">
                        <label
                            class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">Label</label>
                        <input type="text" wire:model.defer="assignLabel"
                            class="w-full px-3 py-2 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                            placeholder="e.g. Office VPS">
                        @error('assignLabel') <span
                        class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="space-y-1 relative">
                    <label
                        class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">Assign
                        User Account</label>
                    <div class="relative">
                        <input type="text" wire:model.live="userSearchQuery"
                            class="w-full px-3 py-2 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                            placeholder="Type Username, Email, or User ID..." autocomplete="off">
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
                                class="absolute z-50 left-0 right-0 mt-1 bg-white dark:bg-[#1a1c29] border border-slate-200 dark:border-[#202230] rounded-xl shadow-xl max-h-48 overflow-y-auto divide-y divide-slate-100 dark:divide-[#202230]">
                                @foreach ($users as $u)
                                    <button type="button"
                                        wire:click="selectUser({{ $u->id }}, '{{ $u->username }}', '{{ $u->email }}')"
                                        class="w-full text-left px-4 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/50 text-xs flex flex-col gap-0.5 text-slate-700 dark:text-slate-200 transition-colors cursor-pointer">
                                        <span class="font-bold">{{ $u->username }} <span
                                                class="text-[9px] text-slate-400 font-normal ml-1">#{{ $u->id }}</span></span>
                                        <span class="text-[10px] text-slate-400">{{ $u->email }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @else
                            <div
                                class="absolute z-50 left-0 right-0 mt-1 bg-white dark:bg-[#1a1c29] border border-slate-200 dark:border-[#202230] rounded-xl shadow-xl p-3 text-xs text-slate-400 italic">
                                No users found matching "{{ $userSearchQuery }}".
                            </div>
                        @endif
                    @endif
                </div>

                <button type="submit"
                    class="px-4 py-2 rounded-xl bg-pink-500 hover:bg-pink-600 text-white font-bold text-xs shadow-md shadow-pink-500/10 transition-all cursor-pointer">
                    Assign and Whitelist
                </button>
            </form>
        </div>

        <!-- Direct Blacklist Form -->
        <div class="bg-white dark:bg-[#181a24] border border-slate-200 dark:border-[#202230] p-6 rounded-3xl shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider mb-2 font-cute">
                Directly Blacklist IP Address
            </h3>

            @if (session()->has('blacklist_success'))
                <div x-data x-init="Swal.fire({
                    title: 'Success!',
                    text: '{{ session('blacklist_success') }}',
                    icon: 'success',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true,
                    background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                    color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a'
                })"></div>
            @endif
            @if (session()->has('blacklist_error'))
                <div x-data x-init="Swal.fire({
                    title: 'Error!',
                    text: '{{ session('blacklist_error') }}',
                    icon: 'error',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true,
                    background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                    color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a'
                })"></div>
            @endif

            <form wire:submit.prevent="addBlacklist" class="space-y-3">
                <div class="space-y-1">
                    <label
                        class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">IP
                        Address</label>
                    <input type="text" wire:model.defer="blacklistIp"
                        class="w-full px-3 py-2 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                        placeholder="e.g. 182.253.11.12">
                    @error('blacklistIp') <span
                    class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-1">
                    <label
                        class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">Reason
                        for Blacklist</label>
                    <input type="text" wire:model.defer="blacklistReason"
                        class="w-full px-3 py-2 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                        placeholder="e.g. Spamming AI endpoints, NSFW generator loops">
                    @error('blacklistReason') <span
                    class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <button type="submit"
                    class="px-4 py-2 rounded-xl bg-rose-500 hover:bg-rose-600 text-white font-bold text-xs shadow-md shadow-rose-500/10 transition-all cursor-pointer">
                    Blacklist IP Address
                </button>
            </form>
        </div>
    </div>

    <!-- IP Lists Tabbed panel -->
    <div class="bg-white dark:bg-[#181a24] border border-slate-200 dark:border-[#202230] rounded-3xl shadow-sm overflow-hidden p-6 md:p-8 space-y-6">
        <!-- Notification list alert -->
        @if (session()->has('list_success'))
            <div x-data x-init="Swal.fire({
                title: 'Success!',
                text: '{{ session('list_success') }}',
                icon: 'success',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a'
            })"></div>
        @endif

        <!-- Tab & Search line -->
        <div
            class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-100 dark:border-[#202230] pb-4">
            <!-- Tabs -->
            <div class="flex gap-2">
                <button wire:click="setTab('whitelist')"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer {{ $activeTab === 'whitelist' ? 'bg-pink-500 text-white shadow-md shadow-pink-500/10' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200' }}">
                    <i class="fas fa-shield-halved mr-1.5"></i> Whitelists
                </button>
                <button wire:click="setTab('blacklist')"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer {{ $activeTab === 'blacklist' ? 'bg-rose-500 text-white shadow-md shadow-rose-500/10' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200' }}">
                    <i class="fas fa-ban mr-1.5"></i> Blacklists
                </button>
            </div>

            <!-- Search input -->
            <div class="relative w-full md:w-64">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <i class="fas fa-search text-xs"></i>
                </span>
                <input type="text" wire:model.live="searchQuery"
                    class="w-full pl-9 pr-4 py-1.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                    placeholder="Search IP, label, user...">
            </div>
        </div>

        <!-- Tab contents -->
        @if ($activeTab === 'whitelist')
            <!-- Whitelisted User IPs Table -->
            <div class="overflow-x-auto border border-slate-100 dark:border-[#202230]/50 rounded-2xl">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-[#11131e] text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-[#202230]/50">
                        <tr class="text-[9px] font-bold uppercase tracking-widest">
                            <th class="py-3.5 px-4">IP Address</th>
                            <th class="py-3.5 px-4">Label</th>
                            <th class="py-3.5 px-4">Assigned User</th>
                            <th class="py-3.5 px-4">Whitelisted At</th>
                            <th class="py-3.5 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody wire:key="whitelist-tbody-page-{{ $this->getPage('whitelistPage') }}" class="divide-y divide-slate-100 dark:divide-[#202230] text-xs page-transition">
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
                            @endphp
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/10 transition-colors">
                                <td class="py-3.5 px-3">
                                    <code
                                        class="font-mono font-bold text-slate-700 dark:text-slate-200 bg-slate-50 dark:bg-slate-800/20 px-2 py-1 rounded-lg">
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
                                            <span
                                                class="font-bold text-slate-700 dark:text-slate-200">{{ $ip->user->username }}</span>
                                            <span class="text-[10px] text-slate-400">{{ $ip->user->email }}</span>
                                        </div>
                                    @else
                                        <span class="italic text-slate-400">Unknown Account</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 text-slate-400">
                                    {{ $ip->created_at->format('d M Y, H:i') }}
                                </td>
                                <td class="py-3.5 px-3 text-right">
                                    <div class="flex justify-end gap-2">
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
                                                class="p-1.5 rounded-lg bg-orange-50 dark:bg-orange-950/20 text-orange-600 hover:bg-orange-100 border border-orange-100 dark:border-orange-900/30 transition-colors cursor-pointer">
                                                <i class="fas fa-ban text-[10px]"></i>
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
                                                class="p-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/20 text-emerald-600 hover:bg-emerald-100 border border-emerald-100 dark:border-emerald-900/30 transition-colors cursor-pointer">
                                                <i class="fas fa-unlock text-[10px]"></i>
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
                                            class="p-1.5 rounded-lg bg-rose-50 dark:bg-rose-950/20 text-rose-600 hover:bg-rose-100 border border-rose-100 dark:border-rose-900/30 transition-colors cursor-pointer">
                                            <i class="fas fa-trash text-[10px]"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-400 dark:text-slate-600 italic">
                                    No whitelisted user IPs found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="pt-4 border-t border-slate-100 dark:border-[#202230]">
                {{ $whitelists->links() }}
            </div>

        @else

            <!-- Blacklisted IPs Table -->
            <div class="overflow-x-auto border border-slate-100 dark:border-[#202230]/50 rounded-2xl">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-[#11131e] text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-[#202230]/50">
                        <tr class="text-[9px] font-bold uppercase tracking-widest">
                            <th class="py-3.5 px-4">IP Address</th>
                            <th class="py-3.5 px-4">Blacklist Reason</th>
                            <th class="py-3.5 px-4">Blacklisted At</th>
                            <th class="py-3.5 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody wire:key="blacklist-tbody-page-{{ $this->getPage('blacklistPage') }}" class="divide-y divide-slate-100 dark:divide-[#202230] text-xs page-transition">
                        @php
                            $query = BlacklistedIp::query();
                            if ($searchQuery) {
                                $query->where('ip_address', 'like', '%' . $searchQuery . '%')
                                    ->orWhere('reason', 'like', '%' . $searchQuery . '%');
                            }
                            $blacklists = $query->paginate(10, ['*'], 'blacklistPage', $this->getPage('blacklistPage'));
                        @endphp
                        @forelse ($blacklists as $b)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/10 transition-colors">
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
                                        title="Remove from Blacklist"
                                        class="p-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/20 text-emerald-600 hover:bg-emerald-100 border border-emerald-100 dark:border-emerald-900/30 transition-colors cursor-pointer">
                                        <i class="fas fa-unlock text-[10px] mr-1"></i> Unblacklist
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
            <div class="pt-4 border-t border-slate-100 dark:border-[#202230]">
                {{ $blacklists->links() }}
            </div>
        @endif
    </div>
</div>