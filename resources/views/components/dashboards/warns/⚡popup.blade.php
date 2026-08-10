<?php

use Livewire\Component;
use App\Models\UserWarn;

new class extends Component {
    public function acknowledge($warnId)
    {
        if (!auth()->check()) return;

        $warn = UserWarn::where('user_id', auth()->id())
            ->where('id', $warnId)
            ->first();

        if ($warn) {
            $warn->is_acknowledged = true;
            $warn->acknowledged_at = now();
            $warn->save();
        }
    }
};
?>

<div>
    @if (auth()->check())
        @php
            $activeWarn = UserWarn::where('user_id', auth()->id())
                ->where('is_acknowledged', false)
                ->orderBy('created_at', 'asc')
                ->first();
        @endphp

        @if ($activeWarn)
            <div class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-md animate-fade-in overflow-y-auto">
                <!-- Skeuomorphic 3D Card Container matching App & Swal Theme -->
                <div class="relative w-full max-w-lg max-h-[85vh] overflow-y-auto my-auto bg-white dark:bg-[#181a24] border border-slate-200 dark:border-[#202230] rounded-xl shadow-2xl p-6 md:p-7 space-y-4 text-slate-800 dark:text-slate-100 glass-card-static custom-scrollbar">
                    
                    <!-- Header with Warning Icon -->
                    <div class="flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-500 border border-amber-500/30 flex items-center justify-center shrink-0 text-lg font-bold shadow-inner">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-md text-[9px] font-extrabold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/30 uppercase tracking-wider font-cute">
                                    {{ __('Official Warning') }}
                                </span>
                                <span class="text-[10px] text-slate-400 font-semibold ml-auto">
                                    {{ $activeWarn->created_at->format('d M Y, H:i') }}
                                </span>
                            </div>
                            <h3 class="text-base font-extrabold text-slate-900 dark:text-white mt-1 leading-snug font-cute">
                                {{ $activeWarn->title }}
                            </h3>
                        </div>
                    </div>

                    <!-- Warning Content Box -->
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-[#11131e]/90 border border-slate-200 dark:border-[#202230] text-xs text-slate-700 dark:text-slate-200 leading-relaxed max-h-60 overflow-y-auto whitespace-pre-line font-medium shadow-inner">
                        {{ $activeWarn->content }}
                    </div>

                    <!-- Notice Note -->
                    <div class="text-[11px] text-slate-400 italic flex items-center gap-2">
                        <i class="fas fa-info-circle text-amber-500 text-xs shrink-0"></i>
                        <span>{{ __('You must acknowledge this warning to continue using the dashboard.') }}</span>
                    </div>

                    <!-- 3D Skeuomorphic Action Button matching App Signature Theme -->
                    <div class="pt-1">
                        <button wire:click="acknowledge({{ $activeWarn->id }})"
                            wire:loading.attr="disabled"
                            class="w-full py-3.5 px-5 rounded-xl btn-skeuo-primary font-extrabold text-xs cursor-pointer flex items-center justify-center gap-2 font-cute uppercase tracking-wider">
                            <i wire:loading.remove wire:target="acknowledge({{ $activeWarn->id }})" class="fas fa-check text-xs"></i>
                            <i wire:loading wire:target="acknowledge({{ $activeWarn->id }})" class="fas fa-spinner fa-spin text-xs"></i>
                            <span>{{ __('I Understand & Acknowledge Warning') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
