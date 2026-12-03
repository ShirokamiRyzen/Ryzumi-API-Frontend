<?php

use Livewire\Component;
use App\Models\Plan;
use App\Models\CategoryPlan;
use App\Models\BackendConfig;
use App\Models\S3Config;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

new class extends Component
{
    // Editing category permissions
    public $editingCategory = null;
    public $selectedPlans = []; // array of plan IDs that have access
    public $allPlansAccess = true; // access type: true (All Plans), false (Specific Plans)

    public function selectCategory($category)
    {
        $this->editingCategory = $category;
        
        // Fetch current plan permissions for this category
        $allowedPlanIds = CategoryPlan::where('category', $category)->pluck('plan_id')->toArray();
        $this->selectedPlans = array_map('strval', $allowedPlanIds);

        if (empty($this->selectedPlans)) {
            $this->allPlansAccess = true;
        } else {
            $this->allPlansAccess = false;
        }
    }

    public function savePermissions()
    {
        $this->validate([
            'editingCategory' => 'required|string',
            'allPlansAccess' => 'required|boolean',
            'selectedPlans' => 'required_if:allPlansAccess,false|array',
        ]);

        // Clear existing permissions for this category
        CategoryPlan::where('category', $this->editingCategory)->delete();

        // If specific access is chosen, insert new records
        if (!$this->allPlansAccess) {
            foreach ($this->selectedPlans as $planId) {
                CategoryPlan::create([
                    'category' => $this->editingCategory,
                    'plan_id' => (int)$planId
                ]);
            }
            session()->flash('success', 'Permissions for category "' . $this->editingCategory . '" set to specific plans.');
        } else {
            session()->flash('success', 'Permissions for category "' . $this->editingCategory . '" reset to All Plans.');
        }

        // Clear Category Plan cache key
        Cache::forget('cat_plans_' . $this->editingCategory);

        $this->editingCategory = null;
        $this->selectedPlans = [];
        $this->allPlansAccess = true;
    }

    public function cancelEdit()
    {
        $this->editingCategory = null;
        $this->selectedPlans = [];
        $this->allPlansAccess = true;
    }

    public function refreshRouteCache()
    {
        // Clear Swagger and backend route caches
        BackendConfig::clearSwaggerCache();

        // Clear all S3 config caches
        try {
            $s3Configs = S3Config::all();
            foreach ($s3Configs as $s3) {
                Cache::forget('s3_config_' . $s3->name);
            }
        } catch (\Exception $e) {
            // Ignore if DB not ready
        }

        session()->flash('success', 'Backend routes, sidebar, and S3 uploader caches flushed successfully!');
    }
};
?>

<div class="space-y-6">
    <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-800 dark:text-white ">{{ __('Route Manager') }}</h2>
            <p class="text-xs text-slate-400 mt-1">{{ __('Set which API subscription plans can access specific categories of endpoints.') }}</p>
        </div>
        <button wire:click="refreshRouteCache"
            wire:loading.attr="disabled"
            class="px-4 py-2 text-xs font-bold rounded-xl bg-primary hover:bg-rose-700 dark:hover:bg-rose-500 text-white transition-all shadow-md shadow-pink-500/10 inline-flex items-center gap-2 cursor-pointer self-start sm:self-auto disabled:opacity-50">
            <i class="fas fa-sync-alt" wire:loading.class="fa-spin"></i>
            <span>{{ __('Refresh Route Cache') }}</span>
        </button>
    </div>

    <!-- Alert Notifications -->
    @if (session()->has('success'))
        <div class="hidden" wire:key="flash-routes-success-{{ \Illuminate\Support\Str::uuid() }}" x-data x-init="window.showToast(@js(__('Success!')), @js(session('success')), 'success')"></div>
    @endif

    @php
        // Fetch categories dynamically from active backend node config
        $activeNode = BackendConfig::where('is_active', true)->first();
        $tagsList = [];
        if ($activeNode) {
            $tagsList = BackendConfig::getSwaggerTags($activeNode);
        }
        $plansList = Plan::all();
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <!-- Left Panel: Permissions Editor -->
        <div class="bg-white dark:bg-card border border-slate-200 dark:border-border p-6 rounded-lg shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider mb-2 ">
                {{ __('ACCESS PERMISSIONS EDITOR') }}
            </h3>

            @if ($editingCategory)
                <div class="p-3 bg-rose-500/10/50 dark:bg-pink-950/5 border border-pink-100 dark:border-pink-900/20 rounded-lg text-xs space-y-1">
                    <div class="font-bold text-slate-700 dark:text-slate-300">Category / Tag</div>
                    <div class="text-rose-500 font-extrabold text-sm">{{ $editingCategory }}</div>
                </div>

                <form wire:submit.prevent="savePermissions" class="space-y-4">
                    <!-- Access Selector -->
                    <div class="space-y-1">
                        <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ __('Access Rule') }}</label>
                        <select wire:model.live="allPlansAccess"
                            class="w-full px-3 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold cursor-pointer">
                            <option value="1">{{ __('Public (All Plans)') }}</option>
                            <option value="0">{{ __('Specific Plans (Restricted)') }}</option>
                        </select>
                    </div>

                    <!-- Plans Selection List -->
                    @if (!$allPlansAccess)
                        <div class="space-y-2 pt-2 border-t border-slate-100 dark:border-border">
                            <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">{{ __('Select Permitted Plans') }}</label>
                            
                            <div class="space-y-2 max-h-48 overflow-y-auto pr-2">
                                @foreach($plansList as $p)
                                    <label class="flex items-center gap-3 p-2 hover:bg-slate-50 dark:hover:bg-muted/40 rounded-xl cursor-pointer select-none">
                                        <input type="checkbox" value="{{ $p->id }}" wire:model="selectedPlans"
                                            class="w-4 h-4 rounded text-rose-500 focus:ring-rose-500/20 border-slate-300 dark:border-border bg-slate-50 dark:bg-muted/50">
                                        <span class="text-xs text-slate-700 dark:text-slate-300 font-semibold">{{ $p->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('selectedPlans') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                        </div>
                    @endif

                    <!-- Action buttons -->
                    <div class="flex gap-2 pt-2">
                        <button type="submit"
                            wire:loading.attr="disabled"
                            wire:target="savePermissions"
                            class="flex-1 py-2.5 rounded-xl bg-primary hover:bg-rose-700 dark:hover:bg-rose-500 text-white font-bold text-xs shadow-md shadow-pink-500/10 transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed inline-flex justify-center items-center gap-1.5">
                            <span wire:loading.remove wire:target="savePermissions">{{ __('Save Permissions') }}</span>
                            <span wire:loading wire:target="savePermissions" class="inline-flex items-center gap-1.5">
                                <i class="fas fa-spinner fa-spin"></i> {{ __('Saving...') }}
                            </span>
                        </button>
                        <button type="button" wire:click="cancelEdit"
                            wire:loading.attr="disabled"
                            wire:target="cancelEdit, savePermissions"
                            class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-border text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-accent font-bold text-xs transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                            {{ __('Cancel') }}
                        </button>
                    </div>
                </form>
            @else
                <div class="p-6 text-center text-slate-400 dark:text-slate-600 bg-slate-50/50 dark:bg-background/10 rounded-lg italic text-xs">
                    <i class="fas fa-mouse-pointer block text-xl text-slate-300 dark:text-slate-700 mb-2"></i>
                    {{ __('Select a category from the table on the right to edit subscription access permissions.') }}
                </div>
            @endif
        </div>

        <!-- Right Panel: Categories Table -->
        <div class="lg:col-span-2 bg-white dark:bg-card border border-slate-200 dark:border-border p-6 rounded-lg shadow-sm overflow-hidden">
            <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider mb-6 ">{{ __('ENDPOINT CATEGORIES') }}</h3>

            @if(!$activeNode)
                <div class="p-6 text-center text-slate-400 dark:text-slate-600 italic">
                    <i class="fas fa-exclamation-triangle mr-1 text-amber-500"></i> No active backend node configured. Please activate a node in Backend Config first.
                </div>
            @else
                <div class="overflow-x-auto border border-slate-100 dark:border-border/60 rounded-lg">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-slate-50 dark:bg-muted/50 text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-border/60">
                            <tr class="text-[9px] font-bold uppercase tracking-widest">
                                <th class="py-3.5 px-4">{{ __('CATEGORY NAME') }}</th>
                                <th class="py-3.5 px-4">{{ __('ACCESS RESTRICTIONS') }}</th>
                                <th class="py-3.5 px-4 text-right">{{ __('ACTION') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-border text-xs">
                            @forelse ($tagsList as $tag)
                                @php
                                    // Fetch current plan names for this category
                                    $allowedPlans = CategoryPlan::where('category', $tag)->with('plan')->get();
                                @endphp
                                <tr wire:key="route-tag-{{ md5($tag) }}" class="hover:bg-slate-50/50 dark:hover:bg-muted/40 transition-colors {{ $editingCategory === $tag ? 'bg-rose-500/10/20 dark:bg-rose-600/5' : '' }}">
                                    <td class="py-3.5 px-3">
                                        <span class="font-bold text-slate-700 dark:text-slate-200 block text-sm">{{ $tag }}</span>
                                    </td>
                                    <td class="py-3.5 px-3">
                                        @if ($allowedPlans->isEmpty())
                                            <span class="px-2.5 py-1 rounded-xl text-[9px] font-bold bg-emerald-100 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/30">
                                                <i class="fas fa-globe text-[8px] mr-1"></i> {{ __('Public (All Plans)') }}
                                            </span>
                                        @else
                                            <div class="flex flex-wrap gap-1.5 items-center">
                                                <span class="text-[9px] font-bold text-slate-400 uppercase mr-1">{{ __('RESTRICTED TO:') }}</span>
                                                @foreach($allowedPlans as $cp)
                                                    @if ($cp->plan)
                                                        <span class="px-2 py-0.5 rounded-lg text-[9px] font-semibold bg-rose-500/10 dark:bg-rose-600/10 text-rose-600 dark:text-rose-400 border border-rose-500/25 dark:border-rose-500/30">
                                                            {{ $cp->plan->name }}
                                                        </span>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-3 text-right">
                                        <button wire:click="selectCategory('{{ $tag }}')"
                                            onclick="document.getElementById('main-content-scroll')?.scrollTo({ top: 0, behavior: 'smooth' })"
                                            wire:loading.attr="disabled"
                                            wire:target="selectCategory('{{ $tag }}')"
                                            title="Edit Access"
                                            class="w-8 h-8 rounded-lg border border-slate-200 dark:border-border text-slate-600 dark:text-slate-300 hover:bg-rose-600 hover:text-white dark:hover:bg-rose-600 hover:border-rose-500 transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center justify-center">
                                            <i wire:loading.remove wire:target="selectCategory('{{ $tag }}')" class="fas fa-edit text-xs"></i>
                                            <i wire:loading wire:target="selectCategory('{{ $tag }}')" class="fas fa-spinner fa-spin text-xs"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-6 text-center text-slate-400 dark:text-slate-600 italic">No categories loaded from Swagger.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
