<?php

use Livewire\Component;
use App\Models\UserWarn;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public $perPage = 10;
    public $searchQuery = '';
    public $filter = 'all';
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

    public function showDetail($warnId)
    {
        $this->selectedWarnId = $warnId;
    }

    public function closeDetail()
    {
        $this->selectedWarnId = null;
    }

    public function acknowledge($warnId)
    {
        $warn = UserWarn::where('user_id', auth()->id())
            ->where('id', $warnId)
            ->first();

        if ($warn) {
            $warn->is_acknowledged = true;
            $warn->acknowledged_at = now();
            $warn->save();
            session()->flash('warn_success', __('Peringatan berhasil dikonfirmasi dan diakui.'));
        }
    }
};
?>

<div class="space-y-6">
    <div class="bg-white dark:bg-[#181a24] p-6 md:p-8 rounded-3xl shadow-sm border border-slate-200 dark:border-[#202230] overflow-hidden">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
            <div>
                <h3 class="text-lg font-extrabold text-slate-800 dark:text-white font-cute flex items-center gap-2">
                    <i class="fas fa-exclamation-triangle text-amber-500"></i>
                    {{ __('My Warnings') }}
                </h3>
                <p class="text-xs text-slate-400 mt-1">
                    {{ __('View and manage all official warnings sent to your account') }}
                </p>
            </div>
        </div>

        @if (session()->has('warn_success'))
            <div x-data x-init="showToast('Success!', '{{ session('warn_success') }}', 'success')"></div>
        @endif

        <!-- Search & Filter Controls -->
        <div class="flex flex-col sm:flex-row gap-4 mb-6">
            <div class="relative flex-1">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 pointer-events-none">
                    <i class="fas fa-search text-xs"></i>
                </span>
                <input type="text" wire:model.live="searchQuery"
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                    placeholder="{{ __('Search warnings by title or message content...') }}">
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
                        <th class="py-3.5 px-4">{{ __('TITLE') }}</th>
                        <th class="py-3.5 px-4">{{ __('PREVIEW CONTENT') }}</th>
                        <th class="py-3.5 px-4">{{ __('DATE RECEIVED') }}</th>
                        <th class="py-3.5 px-4">{{ __('STATUS') }}</th>
                        <th class="py-3.5 px-4 text-right">{{ __('ACTIONS') }}</th>
                    </tr>
                </thead>
                <tbody wire:key="my-warns-tbody-{{ $this->getPage('page') }}" class="divide-y divide-slate-100 dark:divide-[#202230] text-xs page-transition">
                    @php
                        $query = UserWarn::where('user_id', auth()->id());
                        if ($searchQuery) {
                            $q = $searchQuery;
                            $query->where(function ($sub) use ($q) {
                                $sub->where('title', 'like', '%' . $q . '%')
                                    ->orWhere('content', 'like', '%' . $q . '%');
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
                        <tr wire:key="user-warn-row-{{ $warn->id }}" class="hover:bg-slate-50/50 dark:hover:bg-slate-800/10 transition-colors {{ !$warn->is_acknowledged ? 'bg-amber-500/5' : '' }}">
                            <td class="py-4 px-4 font-bold text-slate-800 dark:text-slate-200">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-exclamation-circle text-amber-500 text-xs"></i>
                                    <span class="truncate max-w-xs">{{ $warn->title }}</span>
                                </div>
                            </td>
                            <td class="py-4 px-4 text-slate-500 dark:text-slate-400">
                                <span class="truncate max-w-xs block font-medium" title="{{ $warn->content }}">
                                    {{ Str::limit($warn->content, 60) }}
                                </span>
                            </td>
                            <td class="py-4 px-4 text-slate-400 font-semibold whitespace-nowrap">
                                {{ $warn->created_at->format('d M Y, H:i') }}
                            </td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                @if ($warn->is_acknowledged)
                                    <span class="px-2.5 py-1 rounded-md text-[9px] font-extrabold bg-emerald-100 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/30 inline-flex items-center gap-1">
                                        <i class="fas fa-check-circle text-[10px]"></i>
                                        {{ __('ACKNOWLEDGED') }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-md text-[9px] font-extrabold bg-amber-100 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-200 dark:border-amber-500/30 inline-flex items-center gap-1 animate-pulse">
                                        <i class="fas fa-clock text-[10px]"></i>
                                        {{ __('PENDING ACKNOWLEDGMENT') }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-2">
                                    @if (!$warn->is_acknowledged)
                                        <button wire:click="acknowledge({{ $warn->id }})" title="{{ __('Acknowledge Warning') }}"
                                            class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white font-bold text-[11px] shadow-sm transition-all cursor-pointer inline-flex items-center gap-1">
                                            <i class="fas fa-check text-xs"></i>
                                            <span>{{ __('Acknowledge') }}</span>
                                        </button>
                                    @endif
                                    <button wire:click="showDetail({{ $warn->id }})" title="{{ __('View Details') }}"
                                        class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 font-bold text-[11px] transition-all cursor-pointer inline-flex items-center gap-1">
                                        <i class="fas fa-eye text-xs"></i>
                                        <span>{{ __('Details') }}</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400 italic">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <i class="fas fa-shield-check text-3xl text-slate-300 dark:text-slate-700"></i>
                                    <span>{{ __('No warnings found for your account.') }}</span>
                                </div>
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
                </select>
                <span>entries</span>
            </div>
            <div>
                {{ $warns->links() }}
            </div>
        </div>
    </div>

    <!-- Detail Warning Modal -->
    @if ($selectedWarnId)
        @php
            $warnDetail = UserWarn::where('user_id', auth()->id())->where('id', $selectedWarnId)->first();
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
                                    {{ __('Warning Detail') }}
                                </h4>
                                <p class="text-[11px] text-slate-400">
                                    {{ __('Issued on:') }} {{ $warnDetail->created_at->format('d M Y, H:i') }}
                                </p>
                            </div>
                        </div>
                        <button wire:click="closeDetail" class="w-8 h-8 rounded-xl btn-skeuo-secondary flex items-center justify-center cursor-pointer active:scale-95 shrink-0">
                            <i class="fas fa-times text-xs"></i>
                        </button>
                    </div>

                    <div class="space-y-4 text-xs">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">{{ __('WARNING TITLE') }}</span>
                            <div class="font-bold text-sm text-slate-800 dark:text-slate-100 bg-slate-50 dark:bg-[#11131e] p-3 rounded-xl border border-slate-200 dark:border-[#202230]">
                                {{ $warnDetail->title }}
                            </div>
                        </div>

                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">{{ __('WARNING CONTENT / MESSAGE') }}</span>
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

                    <div class="flex justify-end gap-2 pt-4 border-t border-slate-100 dark:border-[#202230]">
                        @if (!$warnDetail->is_acknowledged)
                            <button wire:click="acknowledge({{ $warnDetail->id }})"
                                class="px-4 py-2.5 rounded-xl btn-skeuo-primary font-extrabold text-xs cursor-pointer flex items-center gap-1.5 font-cute">
                                <i class="fas fa-check text-xs"></i>
                                <span>{{ __('Acknowledge Now') }}</span>
                            </button>
                        @endif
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
