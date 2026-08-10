<?php

use Livewire\Component;
use App\Models\UserWarn;
use App\Models\User;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public $perPage = 10;
    public $searchQuery = '';
    public $filter = 'all';

    // Create Warn Form fields
    public $showCreateModal = false;
    public $targetUserId = '';
    public $warnTitle = '';
    public $warnContent = '';

    // Search user for autocomplete dropdown
    public $userSearchQuery = '';
    public $showUserDropdown = false;

    // Detail Modal
    public $selectedWarnId = null;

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

    public function updatedUserSearchQuery()
    {
        $this->targetUserId = '';
        $this->showUserDropdown = true;
    }

    public function selectUser($userId, $username, $email)
    {
        $this->targetUserId = $userId;
        $this->userSearchQuery = $username . ' (' . $email . ')';
        $this->showUserDropdown = false;
    }

    public function openCreateModal($userId = null)
    {
        if (auth()->user()->role != 1) return;
        $this->resetWarnForm();
        if ($userId) {
            $u = User::find($userId);
            if ($u) {
                $this->targetUserId = $u->id;
                $this->userSearchQuery = $u->username . ' (' . $u->email . ')';
            }
        }
        $this->showCreateModal = true;
    }

    public function closeCreateModal()
    {
        $this->showCreateModal = false;
        $this->resetWarnForm();
    }

    public function resetWarnForm()
    {
        $this->targetUserId = '';
        $this->warnTitle = '';
        $this->warnContent = '';
        $this->userSearchQuery = '';
        $this->showUserDropdown = false;
        $this->resetValidation();
    }

    public function createWarn()
    {
        if (auth()->user()->role != 1) return;

        $this->validate([
            'targetUserId' => 'required|exists:users,id',
            'warnTitle' => 'required|string|max:255',
            'warnContent' => 'required|string',
        ], [
            'targetUserId.required' => __('Pilih pengguna tujuan terlebih dahulu.'),
            'targetUserId.exists' => __('Pengguna tidak ditemukan.'),
            'warnTitle.required' => __('Judul peringatan wajib diisi.'),
            'warnContent.required' => __('Isi peringatan wajib diisi.'),
        ]);

        $targetUser = User::find($this->targetUserId);

        UserWarn::create([
            'user_id' => $this->targetUserId,
            'admin_id' => auth()->id(),
            'title' => $this->warnTitle,
            'content' => $this->warnContent,
            'is_acknowledged' => false,
        ]);

        session()->flash('admin_warn_success', __('Peringatan berhasil dikirim kepada pengguna ') . $targetUser->username . '.');

        $this->closeCreateModal();
    }

    public function deleteWarn($warnId)
    {
        if (auth()->user()->role != 1) return;

        $warn = UserWarn::find($warnId);
        if ($warn) {
            $username = $warn->user ? $warn->user->username : 'User';
            $warn->delete();
            session()->flash('admin_warn_success', __('Peringatan untuk ') . $username . __(' berhasil dihapus.'));
        }
    }

    public function showDetail($warnId)
    {
        $this->selectedWarnId = $warnId;
    }

    public function closeDetail()
    {
        $this->selectedWarnId = null;
    }
};
?>

<div class="space-y-6">
    <div class="bg-white dark:bg-[#181a24] p-6 md:p-8 rounded-3xl shadow-sm border border-slate-200 dark:border-[#202230] overflow-hidden">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
            <div>
                <h3 class="text-lg font-extrabold text-slate-800 dark:text-white font-cute flex items-center gap-2">
                    <i class="fas fa-exclamation-triangle text-rose-500"></i>
                    {{ __('Warn Manager') }}
                </h3>
                <p class="text-xs text-slate-400 mt-1">
                    {{ __('Issue official warnings to users and manage warning logs across the system') }}
                </p>
            </div>
            <button wire:click="openCreateModal()"
                class="px-4 py-2.5 rounded-xl bg-pink-500 hover:bg-pink-600 text-white font-bold transition-all text-xs flex items-center gap-2 cursor-pointer shadow-md shadow-pink-500/10 hover:shadow-pink-500/20">
                <i class="fas fa-plus"></i> {{ __('Give Warn to User') }}
            </button>
        </div>

        @if (session()->has('admin_warn_success'))
            <div x-data x-init="showToast('Success!', '{{ session('admin_warn_success') }}', 'success')"></div>
        @endif

        <!-- Search & Filter Controls -->
        <div class="flex flex-col sm:flex-row gap-4 mb-6">
            <div class="relative flex-1">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 pointer-events-none">
                    <i class="fas fa-search text-xs"></i>
                </span>
                <input type="text" wire:model.live="searchQuery"
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                    placeholder="{{ __('Search by target user, title, or message content...') }}">
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('FILTER:') }}</span>
                <select wire:model.live="filter"
                    class="px-3.5 py-2.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold cursor-pointer">
                    <option value="all">{{ __('All Warnings') }}</option>
                    <option value="pending">{{ __('Pending Acknowledgment') }}</option>
                    <option value="acknowledged">{{ __('Acknowledged') }}</option>
                </select>
            </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto border border-slate-100 dark:border-[#202230]/50 rounded-2xl">
            <table class="w-full text-left border-collapse min-w-[660px]">
                <thead class="bg-slate-50 dark:bg-[#11131e] text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-[#202230]/50">
                    <tr class="text-[10px] font-bold uppercase tracking-widest">
                        <th class="py-3.5 px-4">{{ __('TARGET USER') }}</th>
                        <th class="py-3.5 px-4">{{ __('WARN TITLE') }}</th>
                        <th class="py-3.5 px-4">{{ __('CONTENT PREVIEW') }}</th>
                        <th class="py-3.5 px-4">{{ __('DATE SENT') }}</th>
                        <th class="py-3.5 px-4">{{ __('STATUS') }}</th>
                        <th class="py-3.5 px-4 text-right">{{ __('ACTIONS') }}</th>
                    </tr>
                </thead>
                <tbody wire:key="admin-warns-tbody-{{ $this->getPage('page') }}" class="divide-y divide-slate-100 dark:divide-[#202230] text-xs page-transition">
                    @php
                        $query = UserWarn::with(['user', 'admin']);
                        if ($searchQuery) {
                            $q = $searchQuery;
                            $query->where(function ($sub) use ($q) {
                                $sub->where('title', 'like', '%' . $q . '%')
                                    ->orWhere('content', 'like', '%' . $q . '%')
                                    ->orWhereHas('user', function ($u) use ($q) {
                                        $u->where('username', 'like', '%' . $q . '%')
                                          ->orWhere('email', 'like', '%' . $q . '%');
                                    });
                            });
                        }
                        if ($filter === 'pending') {
                            $query->where('is_acknowledged', false);
                        } elseif ($filter === 'acknowledged') {
                            $query->where('is_acknowledged', true);
                        }
                        $warns = $query->orderBy('created_at', 'desc')->paginate($this->perPage, ['*'], 'page', $this->getPage('page'));
                    @endphp

                    @forelse ($warns as $warn)
                        <tr wire:key="admin-warn-row-{{ $warn->id }}" class="hover:bg-slate-50/50 dark:hover:bg-slate-800/10 transition-colors">
                            <td class="py-4 px-4 font-bold text-slate-800 dark:text-slate-200">
                                @if ($warn->user)
                                    <div class="flex items-center gap-2">
                                        <div x-data="{ imageFailed: false }" class="relative w-6 h-6 shrink-0">
                                            <img x-show="!imageFailed" src="{{ $warn->user->getAvatarUrl() }}" alt="{{ $warn->user->username }}"
                                                class="w-6 h-6 rounded-md object-cover border border-slate-200 dark:border-slate-800"
                                                x-init="if ($el.complete && $el.naturalWidth === 0) imageFailed = true"
                                                x-on:error="imageFailed = true">
                                            <div x-show="imageFailed" class="w-6 h-6 rounded-md bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 flex items-center justify-center font-bold text-[9px]" style="display: none;">
                                                {{ strtoupper(substr($warn->user->username, 0, 2)) }}
                                            </div>
                                        </div>
                                        <span>{{ $warn->user->username }}</span>
                                    </div>
                                @else
                                    <span class="text-slate-400 italic">{{ __('Deleted User') }}</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 font-bold text-slate-700 dark:text-slate-300">
                                <span class="truncate max-w-xs block">{{ $warn->title }}</span>
                            </td>
                            <td class="py-4 px-4 text-slate-500 dark:text-slate-400">
                                <span class="truncate max-w-xs block" title="{{ $warn->content }}">
                                    {{ Str::limit($warn->content, 50) }}
                                </span>
                            </td>
                            <td class="py-4 px-4 text-slate-400 font-semibold whitespace-nowrap">
                                {{ $warn->created_at->format('d M Y, H:i') }}
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                @if ($warn->is_acknowledged)
                                    <span class="px-2 py-0.5 rounded text-[9px] font-bold bg-emerald-100 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/30 uppercase">
                                        {{ __('ACKNOWLEDGED') }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[9px] font-bold bg-amber-100 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-200 dark:border-amber-500/30 uppercase">
                                        {{ __('PENDING') }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <!-- View detail button -->
                                    <button wire:click="showDetail({{ $warn->id }})" title="{{ __('View Details') }}"
                                        class="w-8 h-8 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-all cursor-pointer inline-flex items-center justify-center">
                                        <i class="fas fa-eye text-xs"></i>
                                    </button>

                                    <!-- Delete button -->
                                    <button wire:loading.attr="disabled" wire:target="deleteWarn({{ $warn->id }})"
                                        @click="Swal.fire({
                                                    title: '{{ __('Delete Warning?') }}',
                                                    text: '{{ __('This warning record will be permanently deleted from the database.') }}',
                                                    icon: 'warning',
                                                    showCancelButton: true,
                                                    background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                                                    color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
                                                    confirmButtonColor: '#f43f5e',
                                                    cancelButtonColor: '#64748b',
                                                    confirmButtonText: '{{ __('Yes, delete it!') }}'
                                                }).then((result) => {
                                                    if (result.isConfirmed) {
                                                        $wire.deleteWarn({{ $warn->id }});
                                                    }
                                                })" title="{{ __('Delete Warning') }}"
                                        class="w-8 h-8 rounded-lg bg-rose-500/10 hover:bg-rose-500 text-rose-500 hover:text-white border border-rose-500/30 transition-all cursor-pointer inline-flex items-center justify-center">
                                        <i class="fas fa-trash text-xs"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400 italic">
                                {{ __('No warning logs found.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="flex flex-col sm:flex-row justify-between items-center gap-4 mt-6 pt-4 border-t border-slate-100 dark:border-[#202230]">
            <div class="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                <span>Show</span>
                <select wire:model.live="perPage"
                    class="px-2 py-1.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 outline-none focus:border-pink-500 transition-all font-semibold cursor-pointer">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
                <span>entries</span>
            </div>
            <div>
                {{ $warns->links() }}
            </div>
        </div>
    </div>

    <!-- Create Warn Modal -->
    @if ($showCreateModal)
            <div class="fixed inset-0 z-[90] flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-md animate-fade-in overflow-y-auto">
                <div class="relative w-full max-w-lg max-h-[85vh] overflow-y-auto my-auto bg-white dark:bg-[#181a24] border border-slate-200 dark:border-[#202230] rounded-xl shadow-2xl p-6 md:p-7 space-y-5 text-slate-800 dark:text-slate-100 glass-card-static custom-scrollbar">
                
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 dark:border-[#202230] pb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-pink-500/10 text-pink-500 border border-pink-500/30 flex items-center justify-center text-lg font-bold shadow-inner">
                            <i class="fas fa-bullhorn"></i>
                        </div>
                        <div>
                            <h4 class="font-extrabold text-base text-slate-900 dark:text-white font-cute">
                                {{ __('Give Warn to User') }}
                            </h4>
                            <p class="text-[11px] text-slate-400">
                                {{ __('Create and send an official warning notice to a user') }}
                            </p>
                        </div>
                    </div>
                    <button wire:click="closeCreateModal" class="w-8 h-8 rounded-xl btn-skeuo-secondary flex items-center justify-center cursor-pointer active:scale-95 shrink-0">
                        <i class="fas fa-times text-xs"></i>
                    </button>
                </div>

                <form wire:submit.prevent="createWarn" class="space-y-4 text-xs">
                    <!-- Target User Selection -->
                    <div class="space-y-1 relative">
                        <label class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 block mb-1.5">
                            {{ __('SELECT TARGET USER') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="text" wire:model.live="userSearchQuery"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                                placeholder="{{ __('Type Username, Email, or User ID...') }}" autocomplete="off">
                            @if ($targetUserId)
                                <span class="absolute inset-y-0 right-0 flex items-center pr-3 text-emerald-500">
                                    <i class="fas fa-check-circle text-sm"></i>
                                </span>
                            @endif
                        </div>
                        @error('targetUserId')
                            <span class="text-rose-500 text-[10px] mt-1 block font-semibold">{{ $message }}</span>
                        @enderror

                        <!-- Autocomplete Dropdown Results -->
                        @if ($showUserDropdown && strlen($userSearchQuery) > 0)
                            @php
                                $search = $userSearchQuery;
                                $users = User::where('role', 2)
                                    ->where(function($q) use ($search) {
                                        $q->where('id', 'like', $search . '%')
                                          ->orWhere('username', 'like', '%' . $search . '%')
                                          ->orWhere('email', 'like', '%' . $search . '%');
                                    })
                                    ->limit(5)
                                    ->get();
                            @endphp
                            @if ($users->count() > 0)
                                <div class="absolute z-50 left-0 right-0 mt-1 bg-white dark:bg-[#1a1c29] border border-slate-200 dark:border-[#202230] rounded-xl shadow-xl max-h-48 overflow-y-auto divide-y divide-slate-100 dark:divide-[#202230]">
                                    @foreach ($users as $u)
                                        <button type="button"
                                            wire:click="selectUser({{ $u->id }}, '{{ $u->username }}', '{{ $u->email }}')"
                                            class="w-full text-left px-4 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/50 text-xs flex flex-col gap-0.5 text-slate-700 dark:text-slate-200 transition-colors cursor-pointer">
                                            <span class="font-bold">{{ $u->username }} <span class="text-[9px] text-slate-400 font-normal ml-1">#{{ $u->id }}</span></span>
                                            <span class="text-[10px] text-slate-400">{{ $u->email }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            @else
                                <div class="absolute z-50 left-0 right-0 mt-1 bg-white dark:bg-[#1a1c29] border border-slate-200 dark:border-[#202230] rounded-xl shadow-xl p-3 text-xs text-slate-400 italic">
                                    {{ __('No users found.') }}
                                </div>
                            @endif
                        @endif
                    </div>

                    <!-- Warn Title -->
                    <div>
                        <label class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 block mb-1.5">
                            {{ __('WARN TITLE') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" wire:model="warnTitle"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                            placeholder="{{ __('e.g. Excessive Endpoint Rate Limit Violation') }}">
                        @error('warnTitle')
                            <span class="text-rose-500 text-[10px] mt-1 block font-semibold">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Warn Content -->
                    <div>
                        <label class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 block mb-1.5">
                            {{ __('WARN CONTENT / MESSAGE') }} <span class="text-rose-500">*</span>
                        </label>
                        <textarea wire:model="warnContent" rows="4"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                            placeholder="{{ __('Detailed explanation of the warning, policy violated, or instructions for the user...') }}"></textarea>
                        @error('warnContent')
                            <span class="text-rose-500 text-[10px] mt-1 block font-semibold">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="flex justify-end gap-2 pt-4 border-t border-slate-100 dark:border-[#202230]">
                        <button type="button" wire:click="closeCreateModal"
                            class="px-4 py-2.5 rounded-xl btn-skeuo-secondary font-bold text-xs cursor-pointer font-cute">
                            {{ __('Cancel') }}
                        </button>
                        <button type="submit" wire:loading.attr="disabled"
                            class="px-5 py-2.5 rounded-xl btn-skeuo-primary font-extrabold text-xs cursor-pointer flex items-center gap-1.5 font-cute">
                            <i wire:loading.remove wire:target="createWarn" class="fas fa-paper-plane text-xs"></i>
                            <i wire:loading wire:target="createWarn" class="fas fa-spinner fa-spin text-xs"></i>
                            <span>{{ __('Send Warn') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Detail Modal -->
    @if ($selectedWarnId)
        @php
            $warnDetail = UserWarn::with(['user', 'admin'])->find($selectedWarnId);
        @endphp
        @if ($warnDetail)
            <div class="fixed inset-0 z-[90] flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-md animate-fade-in overflow-y-auto">
                <div class="relative w-full max-w-lg max-h-[85vh] overflow-y-auto my-auto bg-white dark:bg-[#181a24] border border-slate-200 dark:border-[#202230] rounded-xl shadow-2xl p-6 md:p-7 space-y-5 text-slate-800 dark:text-slate-100 glass-card-static custom-scrollbar">
                    
                    <div class="flex items-start justify-between gap-4 border-b border-slate-100 dark:border-[#202230] pb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-500 border border-amber-500/30 flex items-center justify-center text-lg font-bold shadow-inner">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div>
                                <h4 class="font-extrabold text-base text-slate-900 dark:text-white font-cute">
                                    {{ __('Warning Details') }}
                                </h4>
                                <p class="text-[11px] text-slate-400">
                                    {{ __('Sent on:') }} {{ $warnDetail->created_at->format('d M Y, H:i') }}
                                </p>
                            </div>
                        </div>
                        <button wire:click="closeDetail" class="w-8 h-8 rounded-xl btn-skeuo-secondary flex items-center justify-center cursor-pointer active:scale-95 shrink-0">
                            <i class="fas fa-times text-xs"></i>
                        </button>
                    </div>

                    <div class="space-y-4 text-xs">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">{{ __('TARGET USER') }}</span>
                                <span class="font-bold text-slate-800 dark:text-slate-200 block">
                                    {{ $warnDetail->user ? $warnDetail->user->username . ' (' . $warnDetail->user->email . ')' : __('Deleted User') }}
                                </span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">{{ __('SENT BY ADMIN') }}</span>
                                <span class="font-bold text-slate-800 dark:text-slate-200 block">
                                    {{ $warnDetail->admin ? $warnDetail->admin->username : __('System Administrator') }}
                                </span>
                            </div>
                        </div>

                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">{{ __('WARN TITLE') }}</span>
                            <div class="font-bold text-sm text-slate-800 dark:text-slate-100 bg-slate-50 dark:bg-[#11131e] p-3 rounded-xl border border-slate-200 dark:border-[#202230]">
                                {{ $warnDetail->title }}
                            </div>
                        </div>

                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">{{ __('WARN CONTENT / MESSAGE') }}</span>
                            <div class="text-slate-700 dark:text-slate-300 leading-relaxed bg-slate-50 dark:bg-[#11131e] p-4 rounded-xl border border-slate-200 dark:border-[#202230] whitespace-pre-line max-h-60 overflow-y-auto">
                                {{ $warnDetail->content }}
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4 pt-2">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">{{ __('STATUS') }}</span>
                                @if ($warnDetail->is_acknowledged)
                                    <span class="px-2.5 py-1 rounded-md text-[10px] font-extrabold bg-emerald-100 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/30 inline-block font-cute">
                                        {{ __('ACKNOWLEDGED') }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-md text-[10px] font-extrabold bg-amber-100 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-200 dark:border-amber-500/30 inline-block font-cute">
                                        {{ __('PENDING ACKNOWLEDGMENT') }}
                                    </span>
                                @endif
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">{{ __('ACKNOWLEDGED AT') }}</span>
                                <span class="font-semibold text-slate-600 dark:text-slate-300 block">
                                    {{ $warnDetail->acknowledged_at ? $warnDetail->acknowledged_at->format('d M Y, H:i') : '-' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end pt-4 border-t border-slate-100 dark:border-[#202230]">
                        <button wire:click="closeDetail"
                            class="px-4 py-2.5 rounded-xl btn-skeuo-secondary font-bold text-xs cursor-pointer font-cute">
                            {{ __('Close') }}
                        </button>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
