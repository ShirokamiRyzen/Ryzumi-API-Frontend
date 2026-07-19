<?php

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\UserIp;
use Illuminate\Support\Facades\Request;

new class extends Component {
    use WithPagination;

    public $newIpAddress = '';
    public $newIpLabel = '';
    public $editingIpId = null;
    public $editingLabel = '';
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
            session()->flash('error', 'You do not have an active plan. Please verify your email or purchase/upgrade a plan first.');
            return;
        }

        if ($currentCount >= $maxLimit) {
            session()->flash('error', 'IP Whitelist limit reached. You can only whitelist up to ' . $maxLimit . ' IP address(es) on your current plan.');
            return;
        }

        // Check if the IP is blacklisted
        $isBlacklisted = \App\Models\BlacklistedIp::where('ip_address', $this->newIpAddress)->exists();
        if ($isBlacklisted) {
            session()->flash('error', 'This IP address has been blacklisted and cannot be whitelisted.');
            return;
        }

        $this->validate([
            'newIpAddress' => 'required|ip|unique:user_ips,ip_address',
            'newIpLabel' => 'nullable|string|max:100',
        ], [
            'newIpAddress.unique' => 'This IP address has already been whitelisted by another account.',
            'newIpAddress.ip' => 'Please enter a valid IPv4 or IPv6 address.',
        ]);

        $user->ips()->create([
            'ip_address' => $this->newIpAddress,
            'label' => $this->newIpLabel ?: 'Unnamed IP',
        ]);

        // Clear IP Auth cache
        \Illuminate\Support\Facades\Cache::forget('ip_auth_' . str_replace(':', '_', $this->newIpAddress));

        session()->flash('success', 'IP address whitelisted successfully.');

        $this->newIpAddress = '';
        $this->newIpLabel = '';
    }

    public function deleteIp($ipId)
    {
        $ip = auth()->user()->ips()->find($ipId);
        if ($ip) {
            // Check if the IP is blacklisted
            $isBlacklisted = \App\Models\BlacklistedIp::where('ip_address', $ip->ip_address)->exists();
            if ($isBlacklisted) {
                session()->flash('error', 'This IP address is blacklisted and cannot be removed by users.');
                return;
            }
            $ipAddress = $ip->ip_address;
            $ip->delete();
            // Clear IP Auth cache
            \Illuminate\Support\Facades\Cache::forget('ip_auth_' . str_replace(':', '_', $ipAddress));
            session()->flash('success', 'IP address removed successfully.');
        }
    }

    public function startEdit($ipId)
    {
        $ip = auth()->user()->ips()->find($ipId);
        if ($ip) {
            // Check if the IP is blacklisted
            $isBlacklisted = \App\Models\BlacklistedIp::where('ip_address', $ip->ip_address)->exists();
            if ($isBlacklisted) {
                session()->flash('error', 'This IP address is blacklisted and cannot be edited.');
                return;
            }
            $this->editingIpId = $ipId;
            $this->editingLabel = $ip->label;
        }
    }

    public function saveEdit()
    {
        $this->validate([
            'editingLabel' => 'required|string|max:100',
        ]);

        $ip = auth()->user()->ips()->find($this->editingIpId);
        if ($ip) {
            $ip->update([
                'label' => $this->editingLabel,
            ]);
            session()->flash('success', 'IP label updated.');
        }

        $this->editingIpId = null;
        $this->editingLabel = '';
    }

    public function cancelEdit()
    {
        $this->editingIpId = null;
        $this->editingLabel = '';
    }

    public function useCurrentIp()
    {
        $clientIp = request()->ip();
        if ($clientIp && $clientIp !== '127.0.0.1' && $clientIp !== '::1') {
            $this->newIpAddress = $clientIp;
            $this->newIpLabel = 'My Current Device';
        } else {
            session()->flash('error', 'Could not detect a public IP (currently on local/loopback environment).');
        }
    }
};
?>

<div class="space-y-6">
    @php
        $user = auth()->user();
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
            <h2 class="text-xl font-extrabold text-slate-800 dark:text-white font-cute">IP Whitelist Manager</h2>
            <p class="text-xs text-slate-400 mt-1">Manage IP addresses allowed to send API calls on your active
                subscription plan.</p>
        </div>

        <!-- IP Limits Indicator Card -->
        <div
            class="px-5 py-3 rounded-2xl bg-pink-500/5 dark:bg-[#181a27] border border-pink-500/10 dark:border-[#202230] flex items-center gap-4">
            <div>
                <span
                    class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">Whitelist
                    Limit</span>
                <span class="text-lg font-black text-slate-800 dark:text-white font-cute">
                    {{ $currentCount }} <span class="text-xs text-slate-400 font-medium">/ {{ $maxLimit }} IP(s)</span>
                </span>
            </div>
            <!-- Progress Bar -->
            <div class="w-16 h-2 rounded-full bg-slate-100 dark:bg-slate-800/50 overflow-hidden">
                <div class="h-full bg-pink-500 rounded-full"
                    style="width: {{ $maxLimit > 0 ? min(($currentCount / $maxLimit) * 100, 100) : 0 }}%"></div>
            </div>
        </div>
    </div>

    <!-- Alert Notifications -->
    @if (session()->has('success'))
        <div x-data x-init="Swal.fire({
            title: 'Success!',
            text: '{{ session('success') }}',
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

    @if (session()->has('error'))
        <div x-data x-init="Swal.fire({
            title: 'Error!',
            text: '{{ session('error') }}',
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <!-- Left Column: Form & FAQ -->
        <div class="space-y-6">
            <!-- Whitelist Form -->
            <div class="bg-white dark:bg-[#181a24] border border-slate-200 dark:border-[#202230] p-6 rounded-3xl shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider mb-2 font-cute">
                    Whitelist New IP</h3>

                @if ($currentCount >= $maxLimit)
                    <div
                        class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/15 border border-amber-200 dark:border-amber-900/30 text-amber-700 dark:text-amber-400 text-xs leading-relaxed">
                        <i class="fas fa-info-circle mr-1"></i> You have reached your Whitelist IP limit. Delete an existing
                        IP or upgrade your plan to add more.
                    </div>
                @else
                    <form wire:submit.prevent="addIp" class="space-y-4">
                        <div class="space-y-1">
                            <label
                                class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">IP
                                Address</label>
                            <div class="relative">
                                <input type="text" wire:model.defer="newIpAddress"
                                    class="w-full px-3 py-2.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                                    placeholder="e.g. 192.168.1.1">
                            </div>
                            @error('newIpAddress') <span
                            class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                        </div>

                        <div class="space-y-1">
                            <label
                                class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">Label
                                / Name</label>
                            <input type="text" wire:model.defer="newIpLabel"
                                class="w-full px-3 py-2.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                                placeholder="e.g. Production VPS, Home Network">
                            @error('newIpLabel') <span
                            class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                        </div>

                        <!-- Client Current IP helper block -->
                        <div
                            class="p-3 bg-slate-50 dark:bg-slate-800/10 rounded-2xl flex justify-between items-center text-xs gap-3">
                            <div class="space-y-0.5">
                                <span
                                    class="text-[9px] text-slate-400 dark:text-slate-500 uppercase font-bold tracking-wider block">Your
                                    Device IP</span>
                                <code class="font-mono font-bold text-slate-700 dark:text-slate-300">{{ $clientIp }}</code>
                            </div>
                            @if ($clientIp && $clientIp !== '127.0.0.1' && $clientIp !== '::1')
                                <button type="button" wire:click="useCurrentIp"
                                    class="px-2.5 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 text-[10px] font-bold text-slate-600 dark:text-slate-300 transition-all cursor-pointer">
                                    Use This
                                </button>
                            @endif
                        </div>

                        <button type="submit"
                            class="w-full py-2.5 rounded-xl bg-pink-500 hover:bg-pink-600 text-white font-bold text-xs shadow-md shadow-pink-500/10 transition-all cursor-pointer">
                            Add to Whitelist
                        </button>
                    </form>
                @endif
            </div>

            <!-- ASN Blocking FAQ -->
            <div
                class="bg-white dark:bg-[#181a24] p-6 rounded-3xl shadow-sm space-y-4 border border-slate-200 dark:border-[#202230]">
                <h3
                    class="text-xs font-bold text-rose-500 dark:text-rose-400 uppercase tracking-wider flex items-center gap-2 font-cute">
                    <i class="fas fa-info-circle text-xs"></i> ASN Blocking FAQ
                </h3>
                <div class="space-y-3.5 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                    <div class="space-y-1">
                        <p class="font-extrabold text-slate-700 dark:text-slate-200">1. What is ASN Blocking?</p>
                        <p>Autonomous System Number (ASN) blocking restricts access from entire hosting or VPS provider
                            networks (such as DigitalOcean, AWS, Azure, Google Cloud.) due to high rates of abuse/spam.
                        </p>
                    </div>
                    <div class="space-y-1">
                        <p class="font-extrabold text-slate-700 dark:text-slate-200">2. Why does my VPS IP still get a
                            403 response?</p>
                        <p>Even if your VPS IP is added to the whitelist, our security system will reject requests if
                            that IP belongs to a blocked hosting provider ASN.</p>
                    </div>
                    <div class="space-y-1">
                        <p class="font-extrabold text-slate-700 dark:text-slate-200">3. How can I resolve this and
                            access the API?</p>
                        <p>Use another Hosting Provider or Residential IP whose ASN is not blocked. Upgrading Plans
                            <strong>do not</strong> bypass ASN blocks.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- IP Whitelist List Table -->
        <div class="lg:col-span-2 bg-white dark:bg-[#181a24] border border-slate-200 dark:border-[#202230] p-6 rounded-3xl shadow-sm overflow-hidden">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6 pb-4 border-b border-slate-100 dark:border-[#202230]">
                <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider font-cute">
                    Whitelisted IP Addresses</h3>
                
                <!-- Search Input -->
                <div class="relative w-full sm:w-64">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <i class="fas fa-search text-xs"></i>
                    </span>
                    <input type="text" wire:model.live="searchQuery"
                        class="w-full pl-9 pr-4 py-1.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                        placeholder="Search IP, label...">
                </div>
            </div>

            <div class="overflow-x-auto border border-slate-100 dark:border-[#202230]/50 rounded-2xl">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-[#11131e] text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-[#202230]/50">
                        <tr class="text-[9px] font-bold uppercase tracking-widest">
                            <th class="py-3.5 px-4">IP Address</th>
                            <th class="py-3.5 px-4">Label</th>
                            <th class="py-3.5 px-4">Whitelisted At</th>
                            <th class="py-3.5 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody wire:key="ips-tbody-page-{{ $this->getPage('page') }}" class="divide-y divide-slate-100 dark:divide-[#202230] text-xs page-transition">
                        @forelse ($ipsList as $ip)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/10 transition-colors">
                                @php
                                    $isBlacklisted = \App\Models\BlacklistedIp::where('ip_address', $ip->ip_address)->exists();
                                @endphp
                                <td class="py-3.5 px-3">
                                    <code
                                        class="font-mono font-bold text-slate-700 dark:text-slate-200 bg-slate-50 dark:bg-slate-800/20 px-2 py-1 rounded-lg">
                                            {{ $ip->ip_address }}
                                        </code>
                                    @if ($ip->ip_address === $clientIp)
                                        <span
                                            class="ml-1.5 px-2 py-0.5 rounded text-[8px] font-bold bg-pink-100 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 border border-pink-200 dark:border-pink-500/30 uppercase">Current
                                            Device</span>
                                    @endif
                                    @if ($isBlacklisted)
                                        <span
                                            class="ml-1.5 px-2 py-0.5 rounded text-[8px] font-bold bg-rose-100 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-500/30 uppercase">Blacklisted</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3">
                                    @if ($editingIpId === $ip->id)
                                        <div class="flex items-center gap-1.5">
                                            <input type="text" wire:model="editingLabel"
                                                class="px-2 py-1 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 outline-none text-[11px] font-semibold">
                                            <button wire:click="saveEdit" class="text-emerald-500 hover:text-emerald-600"><i
                                                    class="fas fa-check"></i></button>
                                            <button wire:click="cancelEdit" class="text-slate-400 hover:text-slate-500"><i
                                                    class="fas fa-times"></i></button>
                                        </div>
                                    @else
                                        <span class="text-slate-500 dark:text-slate-400 font-semibold flex items-center gap-2">
                                            {{ $ip->label }}
                                            @if (!$isBlacklisted)
                                                <button wire:click="startEdit({{ $ip->id }})"
                                                    class="text-[9px] text-slate-400 hover:text-slate-600 dark:hover:text-slate-300">
                                                    <i class="fas fa-pen"></i>
                                                </button>
                                            @endif
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 text-slate-400">
                                    {{ $ip->created_at->format('d M Y, H:i') }}
                                </td>
                                <td class="py-3.5 px-3 text-right">
                                    @if ($isBlacklisted)
                                        <span class="text-[10px] text-rose-500 font-bold uppercase select-none"><i
                                                class="fas fa-lock mr-1"></i>Blocked</span>
                                    @else
                                        <button @click="Swal.fire({
                                                title: 'Remove IP Address?',
                                                text: 'Are you sure you want to remove this IP address from your whitelist?',
                                                icon: 'warning',
                                                showCancelButton: true,
                                                background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                                                color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
                                                confirmButtonColor: '#f43f5e',
                                                cancelButtonColor: '#64748b',
                                                confirmButtonText: 'Yes, remove IP'
                                            }).then((result) => {
                                                if (result.isConfirmed) {
                                                    $wire.deleteIp({{ $ip->id }});
                                                }
                                            })"
                                            title="Remove Whitelist"
                                            class="p-1.5 rounded-lg bg-rose-50 dark:bg-rose-950/20 text-rose-600 hover:bg-rose-100 border border-rose-100 dark:border-rose-900/30 transition-colors cursor-pointer">
                                            <i class="fas fa-trash text-[10px]"></i>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-slate-400 dark:text-slate-600 italic">
                                    <i
                                        class="fas fa-shield-halved block text-xl text-slate-300 dark:text-slate-700 mb-2"></i>
                                    No IP addresses whitelisted. Please add your client IP address to allow API requests.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="pt-4 border-t border-slate-100 dark:border-[#202230] mt-4">
                {{ $ipsList->links() }}
            </div>
        </div>
    </div>
</div>