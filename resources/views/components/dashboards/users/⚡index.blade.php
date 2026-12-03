<?php

use Livewire\Component;
use App\Models\User;
use App\Models\UserWarn;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

new class extends Component {
    use WithPagination;

    public $perPage = 10;
    public $searchQuery = '';
    public $filter = 'all';
    public $suspendingUserId = null;
    public $suspendNote = '';
    public $warningUserId = null;
    public $warnTitle = '';
    public $warnContent = '';

    public function updatingSearchQuery()
    {
        $this->resetPage();
    }

    public function updatingFilter()
    {
        $this->resetPage();
    }

    public function updatedPerPage()
    {
        $this->resetPage();
    }

    public function startSuspend($userId)
    {
        if (auth()->user()->role != 1)
            return;
        $this->suspendingUserId = $userId;
        $this->suspendNote = '';
    }

    public function cancelSuspend()
    {
        $this->suspendingUserId = null;
        $this->suspendNote = '';
    }

    public function confirmSuspend()
    {
        if (auth()->user()->role != 1)
            return;
        if (!$this->suspendingUserId)
            return;

        $usr = User::find($this->suspendingUserId);
        if (!$usr || $usr->role == 1)
            return;

        $usr->is_suspended = true;
        $usr->suspended_note = $this->suspendNote ?: 'Violating API usage policies';
        $usr->save();

        // Flush all IP cache for this user
        foreach ($usr->ips as $ip) {
            Cache::forget('ip_auth_' . str_replace(':', '_', $ip->ip_address));
        }

        // Force logout: delete database sessions
        DB::table('sessions')->where('user_id', $usr->id)->delete();

        session()->flash('user_success', 'Pengguna ' . $usr->username . ' berhasil di-suspend.');

        $this->suspendingUserId = null;
        $this->suspendNote = '';
    }

    public function unsuspendUser($userId)
    {
        if (auth()->user()->role != 1)
            return;

        $usr = User::find($userId);
        if (!$usr)
            return;

        $usr->is_suspended = false;
        $usr->suspended_note = null;
        $usr->save();

        // Flush all IP cache for this user
        foreach ($usr->ips as $ip) {
            Cache::forget('ip_auth_' . str_replace(':', '_', $ip->ip_address));
        }

        session()->flash('user_success', 'Pengguna ' . $usr->username . ' berhasil diaktifkan kembali.');
    }

    public function startWarn($userId)
    {
        if (auth()->user()->role != 1) return;
        $this->warningUserId = $userId;
        $this->warnTitle = '';
        $this->warnContent = '';
    }

    public function cancelWarn()
    {
        $this->warningUserId = null;
        $this->warnTitle = '';
        $this->warnContent = '';
    }

    public function confirmWarn()
    {
        if (auth()->user()->role != 1) return;
        if (!$this->warningUserId) return;

        $usr = User::find($this->warningUserId);
        if (!$usr) return;

        if (empty(trim($this->warnTitle)) || empty(trim($this->warnContent))) {
            session()->flash('user_error', 'Judul dan isi peringatan wajib diisi.');
            return;
        }

        UserWarn::create([
            'user_id' => $usr->id,
            'admin_id' => auth()->id(),
            'title' => trim($this->warnTitle),
            'content' => trim($this->warnContent),
            'is_acknowledged' => false,
        ]);

        session()->flash('user_success', 'Peringatan berhasil dikirimkan kepada ' . $usr->username . '.');
        $this->cancelWarn();
    }

    public function deleteUser($userId)
    {
        if (auth()->user()->role != 1)
            return;

        $usr = User::find($userId);
        if (!$usr)
            return;

        // Prevent deleting oneself
        if ($userId == auth()->id()) {
            session()->flash('user_error', 'Anda tidak dapat menghapus akun Anda sendiri.');
            return;
        }

        // Prevent deleting other admins
        if ($usr->role == 1) {
            session()->flash('user_error', 'Anda tidak diizinkan untuk menghapus sesama Administrator.');
            return;
        }

        $usr->delete();
        session()->flash('user_success', 'Pengguna berhasil dihapus dari database.');
    }
};
?>

<div class="space-y-6">
    <div
        class="bg-white dark:bg-card p-6 md:p-8 rounded-lg shadow-sm border border-slate-200 dark:border-border overflow-hidden">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
            <div>
                <h3 class="text-lg font-extrabold text-slate-800 dark:text-white ">{{ __('User Management') }}
                </h3>
                <p class="text-xs text-slate-400 mt-1">
                    {{ __('View, adjust roles, and remove users from the platform database') }}</p>
            </div>
            <a href="/dashboard/users/add" wire:navigate
                class="h-9 px-4 rounded-md bg-primary hover:bg-rose-700 dark:hover:bg-rose-500 text-primary-foreground font-medium transition-colors text-xs inline-flex items-center gap-2 cursor-pointer">
                <i class="fas fa-plus text-[11px]"></i> {{ __('Add New User') }}
            </a>
        </div>

        <!-- Search & Filter Controls -->
        <div class="flex flex-col sm:flex-row gap-4 mb-6">
            <div class="relative flex-1">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 pointer-events-none">
                    <i class="fas fa-search text-xs"></i>
                </span>
                <input type="text" wire:model.live="searchQuery"
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                    placeholder="{{ __('Search by username, email, phone, or User ID...') }}">
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span
                    class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('FILTER:') }}</span>
                <select wire:model.live="filter"
                    class="px-3.5 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold cursor-pointer">
                    <option value="all">{{ __('All Users') }}</option>
                    <option value="unverified">{{ __('Unverified Email') }}</option>
                    <option value="verified">{{ __('Verified Email') }}</option>
                    <option value="suspended">{{ __('Suspended Users') }}</option>
                    <option value="admin">{{ __('Admins Only') }}</option>
                    <option value="user">{{ __('Regular Users') }}</option>
                </select>
            </div>
        </div>

        @if (session()->has('user_success'))
            <div class="hidden" wire:key="flash-users-success-{{ \Illuminate\Support\Str::uuid() }}" x-data x-init="window.showToast(@js(__('Success!')), @js(session('user_success')), 'success')"></div>
        @endif

        @if (session()->has('warning'))
            <div class="hidden" wire:key="flash-users-warning-{{ \Illuminate\Support\Str::uuid() }}" x-data x-init="window.showToast(@js(__('Warning!')), @js(strip_tags(session('warning'))), 'warning')"></div>
        @endif

        @if (session()->has('user_error'))
            <div class="hidden" wire:key="flash-users-error-{{ \Illuminate\Support\Str::uuid() }}" x-data x-init="window.showToast(@js(__('Error!')), @js(session('user_error')), 'error')"></div>
        @endif

        <!-- Responsive Table -->
        <div class="overflow-x-auto border border-slate-100 dark:border-border/60 rounded-lg">
            <table class="w-full text-left border-collapse">
                <thead
                    class="bg-slate-50 dark:bg-muted/50 text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-border/60">
                    <tr class="text-[10px] font-bold uppercase tracking-widest">
                        <th class="py-3.5 px-4">{{ __('USER') }}</th>
                        <th class="py-3.5 px-4">{{ __('EMAIL') }}</th>
                        <th class="py-3.5 px-4">{{ __('PHONE') }}</th>
                        <th class="py-3.5 px-4">{{ __('ROLE') }}</th>
                        <th class="py-3.5 px-4">{{ __('JOINED DATE') }}</th>
                        <th class="py-3.5 px-4 text-right">{{ __('ACTIONS') }}</th>
                    </tr>
                </thead>
                <tbody wire:key="users-tbody-page-{{ $this->getPage('page') }}"
                    class="divide-y divide-slate-100 dark:divide-border text-xs page-transition">
                    @php
                        $query = User::query();
                        if ($searchQuery) {
                            $q = $searchQuery;
                            $query->where(function ($sub) use ($q) {
                                $sub->where('username', 'like', '%' . $q . '%')
                                    ->orWhere('email', 'like', '%' . $q . '%')
                                    ->orWhere('phone', 'like', '%' . $q . '%')
                                    ->orWhere('id', 'like', $q . '%');
                            });
                        }
                        if ($filter === 'unverified') {
                            $query->whereNull('email_verified_at');
                        } elseif ($filter === 'verified') {
                            $query->whereNotNull('email_verified_at');
                        } elseif ($filter === 'suspended') {
                            $query->where('is_suspended', true);
                        } elseif ($filter === 'admin') {
                            $query->where('role', 1);
                        } elseif ($filter === 'user') {
                            $query->where('role', 2);
                        }
                        $users = $query->paginate($this->perPage, ['*'], 'page', $this->getPage('page'));
                    @endphp
                    @foreach ($users as $usr)
                        <tr wire:key="user-row-{{ $usr->id }}"
                            class="hover:bg-slate-50/50 dark:hover:bg-muted/40 transition-colors {{ $usr->is_suspended ? 'bg-rose-500/5' : '' }}">
                            <td class="py-4 px-4 font-bold text-slate-700 dark:text-slate-200 flex items-center gap-2.5">
                                <div x-data="{ imageFailed: false }" class="relative w-8 h-8 shrink-0">
                                    <img x-show="!imageFailed" src="{{ $usr->getAvatarUrl() }}" alt="{{ $usr->username }}"
                                        class="w-8 h-8 rounded-lg object-cover border border-slate-200 dark:border-border"
                                        x-init="if ($el.complete && $el.naturalWidth === 0) imageFailed = true"
                                        x-on:error="imageFailed = true">
                                    <div x-show="imageFailed"
                                        class="w-8 h-8 rounded-lg bg-rose-500/10 dark:bg-pink-900/30 text-rose-600 dark:text-rose-400 flex items-center justify-center font-bold "
                                        style="display: none;">
                                        {{ strtoupper(substr($usr->username, 0, 2)) }}
                                    </div>
                                </div>
                                <div class="flex flex-col">
                                    <div class="flex items-center gap-1.5">
                                        <span>{{ $usr->username }}</span>
                                        @if ($usr->is_suspended)
                                            <span
                                                class="px-1.5 py-0.5 rounded text-[8px] font-bold bg-rose-100 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-500/30 uppercase tracking-wider">{{ __('SUSPENDED') }}</span>
                                        @endif
                                    </div>
                                    @if ($usr->is_suspended && $usr->suspended_note)
                                        <span class="text-[9px] text-rose-500/70 font-normal italic mt-0.5 max-w-xs truncate"
                                            title="{{ $usr->suspended_note }}">
                                            {{ __('Note:') }} {{ $usr->suspended_note }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-4 px-4 text-slate-500 dark:text-slate-400">
                                <span class="inline-flex items-center gap-1.5">
                                    {{ $usr->email }}
                                    @if ($usr->email_verified_at)
                                        <i class="fas fa-check-circle text-emerald-500 text-[10px]" title="Verified"></i>
                                    @else
                                        <i class="fas fa-times-circle text-slate-300 dark:text-slate-600 text-[10px]"
                                            title="Not verified"></i>
                                    @endif
                                </span>
                            </td>
                            <td class="py-4 px-4 text-slate-500 dark:text-slate-400 font-semibold">{{ $usr->phone ?? '-' }}
                            </td>
                            <td class="py-4 px-4">
                                @if ($usr->role == 1)
                                    <span
                                        class="px-2 py-0.5 rounded-md text-[9px] font-bold bg-rose-500/10 dark:bg-rose-600/10 text-rose-600 dark:text-rose-400 border border-rose-500/25 dark:border-rose-500/30">{{ __('ADMIN') }}</span>
                                @else
                                    <span
                                        class="px-2 py-0.5 rounded-md text-[9px] font-bold bg-indigo-100 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-500/30">{{ __('USER') }}</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-slate-400">{{ $usr->created_at->format('d M Y') }}</td>
                            <td class="py-4 px-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <!-- Give Warn Action -->
                                    <div>
                                        @if ($usr->role == 2)
                                            <button wire:click="startWarn({{ $usr->id }})" title="Give Warn to User"
                                                class="w-8 h-8 rounded-lg bg-rose-600/10 hover:bg-rose-600 text-rose-500 hover:text-white border border-rose-500/30 transition-all cursor-pointer inline-flex items-center justify-center">
                                                <i class="fas fa-exclamation-triangle text-xs"></i>
                                            </button>
                                        @endif
                                    </div>

                                    <!-- Suspend / Unsuspend Action -->
                                    <div>
                                        @if ($usr->role == 2)
                                            @if ($usr->is_suspended)
                                                <button wire:click="unsuspendUser({{ $usr->id }})" title="Unsuspend User"
                                                    class="w-8 h-8 rounded-lg bg-emerald-500/10 hover:bg-emerald-500 text-emerald-500 hover:text-white border border-emerald-500/30 transition-all cursor-pointer inline-flex items-center justify-center">
                                                    <i class="fas fa-user-check text-xs"></i>
                                                </button>
                                            @else
                                                <button wire:click="startSuspend({{ $usr->id }})" title="Suspend User"
                                                    class="w-8 h-8 rounded-lg bg-amber-500/10 hover:bg-amber-500 text-amber-500 hover:text-white border border-amber-500/30 transition-all cursor-pointer inline-flex items-center justify-center">
                                                    <i class="fas fa-user-slash text-xs"></i>
                                                </button>
                                            @endif
                                        @endif
                                    </div>

                                    <!-- Edit / Protected Action -->
                                    <div>
                                        @if ($usr->role != 1 || $usr->id == auth()->id())
                                            <a href="/dashboard/users/edit/{{ $usr->id }}" wire:navigate title="Edit User"
                                                class="w-8 h-8 rounded-lg border border-slate-200 dark:border-border text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-accent transition-all cursor-pointer inline-flex items-center justify-center">
                                                <i class="fas fa-edit text-xs"></i>
                                            </a>
                                        @else
                                            <span title="Administrator Protected"
                                                class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-muted text-slate-400 dark:text-slate-500 border border-slate-200 dark:border-border select-none inline-flex items-center justify-center cursor-not-allowed">
                                                <i class="fas fa-lock text-xs"></i>
                                            </span>
                                        @endif
                                    </div>

                                    <!-- Delete Action -->
                                    <div>
                                        @if ($usr->role == 2)
                                            <button wire:loading.attr="disabled" wire:target="deleteUser({{ $usr->id }})"
                                                @click="Swal.fire({
                                                            title: 'Are you sure?',
                                                            text: 'All data associated with this user will be permanently deleted from the database.',
                                                            icon: 'warning',
                                                            showCancelButton: true,
                                                            background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                                                            color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
                                                            confirmButtonColor: '#f43f5e',
                                                            cancelButtonColor: '#64748b',
                                                            confirmButtonText: 'Yes, delete it!'
                                                        }).then((result) => {
                                                            if (result.isConfirmed) {
                                                                $wire.deleteUser({{ $usr->id }});
                                                            }
                                                        })" title="Delete User"
                                                class="w-8 h-8 rounded-lg bg-rose-500/10 hover:bg-rose-500 text-rose-500 hover:text-white border border-rose-500/30 transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center justify-center">
                                                <i wire:loading.remove wire:target="deleteUser({{ $usr->id }})"
                                                    class="fas fa-trash text-xs"></i>
                                                <i wire:loading wire:target="deleteUser({{ $usr->id }})"
                                                    class="fas fa-spinner fa-spin text-xs"></i>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>

                        <!-- Suspend Form Row -->
                        @if ($suspendingUserId === $usr->id)
                            <tr wire:key="user-suspend-row-{{ $usr->id }}" class="bg-amber-500/[0.03] dark:bg-amber-500/[0.02]">
                                <td colspan="6" class="p-4 border-b border-amber-200/20">
                                    <div
                                        class="flex flex-col sm:flex-row items-start sm:items-end justify-between gap-4 max-w-4xl mx-auto">
                                        <div class="space-y-1.5 w-full">
                                            <label
                                                class="text-[9px] font-bold text-amber-500 uppercase tracking-widest block">Reason
                                                for Suspend (Optional Note)</label>
                                            <input type="text" wire:model.defer="suspendNote"
                                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-amber-500 transition-all font-semibold"
                                                placeholder="e.g. Terms of service violations, spamming endpoints...">
                                        </div>
                                        <div class="flex gap-2 shrink-0">
                                            <button wire:click="confirmSuspend"
                                                class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs shadow-md shadow-amber-500/10 transition-all cursor-pointer">
                                                Confirm Suspend
                                            </button>
                                            <button wire:click="cancelSuspend"
                                                class="px-4 py-2.5 rounded-xl bg-slate-200 hover:bg-slate-300 dark:bg-muted dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs transition-all cursor-pointer">
                                                Cancel
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endif

                        <!-- Warn Form Row -->
                        @if ($warningUserId === $usr->id)
                            <tr class="bg-rose-600/[0.03] dark:bg-rose-600/[0.02]">
                                <td colspan="6" class="p-4 border-b border-rose-500/25/20">
                                    <div class="space-y-3 max-w-4xl mx-auto">
                                        <div class="flex items-center justify-between">
                                            <span class="text-[10px] font-extrabold text-rose-500 uppercase tracking-widest flex items-center gap-1.5 ">
                                                <i class="fas fa-bullhorn"></i> {{ __('Give Warn to') }} {{ $usr->username }}
                                            </span>
                                            <button wire:click="cancelWarn" class="w-7 h-7 rounded-lg bg-slate-100 dark:bg-muted/50 border border-slate-200 dark:border-border text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 flex items-center justify-center transition-all cursor-pointer shadow-sm active:scale-95 shrink-0">
                                                <i class="fas fa-times text-xs"></i>
                                            </button>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label class="text-[9px] font-bold text-slate-500 uppercase block mb-1">{{ __('Warn Title') }} *</label>
                                                <input type="text" wire:model.defer="warnTitle"
                                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                                                    placeholder="{{ __('e.g. Terms of Service Warning') }}">
                                            </div>
                                            <div>
                                                <label class="text-[9px] font-bold text-slate-500 uppercase block mb-1">{{ __('Warn Content') }} *</label>
                                                <input type="text" wire:model.defer="warnContent"
                                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                                                    placeholder="{{ __('e.g. Please refrain from excessive requests...') }}">
                                            </div>
                                        </div>
                                        <div class="flex justify-end gap-2 pt-1">
                                            <button wire:click="confirmWarn"
                                                class="px-4 py-2.5 rounded-xl bg-primary hover:bg-rose-700 dark:hover:bg-rose-500 text-white font-bold text-xs shadow-md shadow-pink-500/10 transition-all cursor-pointer ">
                                                {{ __('Send Warn') }}
                                            </button>
                                            <button wire:click="cancelWarn"
                                                class="px-4 py-2.5 rounded-xl bg-slate-200 hover:bg-slate-300 dark:bg-muted dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs transition-all cursor-pointer">
                                                {{ __('Cancel') }}
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Pagination Controls -->
        <div
            class="flex flex-col sm:flex-row justify-between items-center gap-4 mt-6 pt-4 border-t border-slate-100 dark:border-border">
            <div class="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                <span>Show</span>
                <select wire:model.live="perPage"
                    class="px-2 py-1.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 outline-none focus:border-rose-500 transition-all font-semibold cursor-pointer">
                    <option value="10">10</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                    <option value="500">500</option>
                </select>
                <span>entries</span>
            </div>
            <div>
                {{ $users->links() }}
            </div>
        </div>
    </div>
</div>