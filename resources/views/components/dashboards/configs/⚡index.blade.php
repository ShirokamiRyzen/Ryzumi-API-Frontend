<?php

use Livewire\Component;
use App\Models\BackendConfig;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public $perPage = 10;

    public function updatedPerPage()
    {
        $this->resetPage();
    }

    public $name = '';
    public $region = '';
    public $api_url = '';
    public $api_key = '';
    public $is_active = true;

    public $editingId = null;

    public function save()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'region' => 'required|string|max:255',
            'api_url' => 'required|url|max:255',
            'api_key' => 'nullable|string|max:255',
        ]);

        $api_url = rtrim($this->api_url, '/');

        // Set all other nodes to inactive if this node is set to active
        if ($this->is_active) {
            BackendConfig::where('id', '!=', $this->editingId)->update(['is_active' => false]);
        }

        $data = [
            'name' => $this->name,
            'region' => $this->region,
            'api_url' => $api_url,
            'api_key' => $this->api_key,
            'is_active' => $this->is_active,
        ];

        if ($this->editingId) {
            $config = BackendConfig::find($this->editingId);
            $config->update($data);
            session()->flash('success', 'Backend Node berhasil diperbarui.');
        } else {
            BackendConfig::create($data);
            session()->flash('success', 'Backend Node baru berhasil ditambahkan.');
        }

        // Clear sidebar tags cache to reload next time
        if ($this->editingId) {
            \Illuminate\Support\Facades\Cache::forget('swagger_tags_' . $this->editingId);
            \Illuminate\Support\Facades\Cache::forget('swagger_data_' . $this->editingId);
        }

        $this->resetFields();
    }

    public function edit($id)
    {
        $config = BackendConfig::find($id);
        if (!$config) return;

        $this->editingId = $config->id;
        $this->name = $config->name;
        $this->region = $config->region;
        $this->api_url = $config->api_url;
        $this->api_key = $config->api_key;
        $this->is_active = $config->is_active;
    }

    public function delete($id)
    {
        BackendConfig::destroy($id);
        // Clear cached tags
        \Illuminate\Support\Facades\Cache::forget('swagger_tags_' . $id);
        \Illuminate\Support\Facades\Cache::forget('swagger_data_' . $id);
        session()->flash('success', 'Backend Node berhasil dihapus.');
    }

    public function resetFields()
    {
        $this->editingId = null;
        $this->name = '';
        $this->region = '';
        $this->api_url = '';
        $this->api_key = '';
        $this->is_active = true;
    }
};
?>

<div class="space-y-6">
    <div class="mb-4">
        <h2 class="text-xl font-extrabold text-slate-800 dark:text-white font-cute">Backend configurations</h2>
        <p class="text-xs text-slate-400 mt-1">Configure backend nodes to generate dynamic menus and interactive swagger documentation</p>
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <!-- Form Panel -->
        <div class="bg-white dark:bg-[#181a24] border border-slate-200 dark:border-[#202230] p-6 rounded-3xl shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider mb-2 font-cute">
                {{ $editingId ? 'Edit Node Config' : 'Add Backend Node' }}
            </h3>

            <form wire:submit.prevent="save" class="space-y-4">
                <!-- Node Name -->
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Node Name</label>
                    <input type="text" wire:model.defer="name"
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                        placeholder="e.g. Ryzumi API Node 1">
                    @error('name') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <!-- Region -->
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Region</label>
                    <input type="text" wire:model.defer="region"
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                        placeholder="e.g. SG-01 or DEV">
                    @error('region') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <!-- API URL -->
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">API Endpoint URL</label>
                    <input type="text" wire:model.defer="api_url"
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                        placeholder="e.g. http://localhost:3010">
                    @error('api_url') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <!-- API Authorization Key -->
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">API Authorization Key</label>
                    <input type="password" wire:model.defer="api_key"
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                        placeholder="Enter backend authorization key">
                    @error('api_key') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <!-- Active Toggle -->
                <div class="flex items-center gap-3 pt-2">
                    <input type="checkbox" id="is_active" wire:model="is_active"
                        class="w-4 h-4 rounded text-pink-500 focus:ring-pink-500/20 border-slate-300 dark:border-slate-800 bg-slate-50 dark:bg-[#11131e]">
                    <label for="is_active" class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider select-none cursor-pointer">Set as Active Node</label>
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit"
                        class="flex-1 py-2.5 rounded-xl bg-pink-500 hover:bg-pink-600 text-white font-bold text-xs shadow-md shadow-pink-500/10 transition-all cursor-pointer">
                        {{ $editingId ? 'Update Node' : 'Add Node' }}
                    </button>
                    @if ($editingId)
                        <button type="button" wire:click="resetFields"
                            class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 font-bold text-xs transition-all cursor-pointer">
                            Cancel
                        </button>
                    @endif
                </div>
            </form>
        </div>

        <!-- Table Panel -->
        <div class="lg:col-span-2 bg-white dark:bg-[#181a24] border border-slate-200 dark:border-[#202230] p-6 rounded-3xl shadow-sm overflow-hidden">
            <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider mb-6 font-cute">Configured Nodes</h3>

            <div class="overflow-x-auto border border-slate-100 dark:border-[#202230]/50 rounded-2xl">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-[#11131e] text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-[#202230]/50">
                        <tr class="text-[9px] font-bold uppercase tracking-widest">
                            <th class="py-3.5 px-4">Node Details</th>
                            <th class="py-3.5 px-4">Region</th>
                            <th class="py-3.5 px-4">API URL & Auth</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody wire:key="nodes-tbody-page-{{ $this->getPage('page') }}" class="divide-y divide-slate-100 dark:divide-[#202230] text-xs page-transition">
                        @php
                            $nodes = BackendConfig::paginate($this->perPage, ['*'], 'page', $this->getPage('page'));
                        @endphp
                        @forelse ($nodes as $node)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/10 transition-colors">
                                <td class="py-3.5 px-3">
                                    <span class="font-bold text-slate-700 dark:text-slate-200 block">{{ $node->name }}</span>
                                </td>
                                <td class="py-3.5 px-3 font-semibold text-slate-600 dark:text-slate-300">{{ $node->region }}</td>
                                <td class="py-3.5 px-3 text-slate-400 font-mono text-[10px] space-y-1">
                                    <div class="select-all">{{ $node->api_url }}</div>
                                    <div class="text-[9px] text-slate-400 dark:text-slate-500">
                                        <i class="fas fa-key text-[8px] mr-1"></i>
                                        @if($node->api_key)
                                            <span class="bg-slate-100 dark:bg-slate-800 px-1 py-0.5 rounded">
                                                {{ substr($node->api_key, 0, 6) }}***{{ substr($node->api_key, -4) }}
                                            </span>
                                        @else
                                            <span class="italic text-slate-400">None</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3.5 px-3">
                                    @if ($node->is_active)
                                        <span class="px-2 py-0.5 rounded-md text-[8px] font-bold bg-pink-100 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 border border-pink-200 dark:border-pink-500/30">ACTIVE</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-md text-[8px] font-bold bg-slate-100 dark:bg-[#202230] text-slate-500 dark:text-slate-500 border border-slate-200 dark:border-transparent">STANDBY</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button wire:click="edit({{ $node->id }})" title="Edit"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-500 dark:text-slate-400 transition-colors cursor-pointer">
                                            <i class="fas fa-edit text-[10px]"></i>
                                        </button>
                                        <button @click="Swal.fire({
                                                title: 'Delete Backend Node?',
                                                text: 'Are you sure you want to delete this backend node configuration?',
                                                icon: 'warning',
                                                showCancelButton: true,
                                                background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                                                color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
                                                confirmButtonColor: '#f43f5e',
                                                cancelButtonColor: '#64748b',
                                                confirmButtonText: 'Yes, delete node'
                                            }).then((result) => {
                                                if (result.isConfirmed) {
                                                    $wire.delete({{ $node->id }});
                                                }
                                            })"
                                            title="Delete"
                                            class="p-1.5 rounded-lg bg-rose-50 dark:bg-rose-950/20 text-rose-600 hover:bg-rose-100 border border-rose-100 dark:border-rose-900/30 transition-colors cursor-pointer">
                                            <i class="fas fa-trash text-[10px]"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-400 dark:text-slate-600 italic">No Backend configurations found. Add one on the left.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination Controls -->
            <div class="flex flex-col sm:flex-row justify-between items-center gap-4 mt-6 pt-4 border-t border-slate-100 dark:border-[#202230]">
                <div class="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                    <span>Show</span>
                    <select wire:model.live="perPage" class="px-2 py-1.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 outline-none focus:border-pink-500 transition-all font-semibold cursor-pointer">
                        <option value="10">10</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                        <option value="500">500</option>
                    </select>
                    <span>entries</span>
                </div>
                <div>
                    {{ $nodes->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
