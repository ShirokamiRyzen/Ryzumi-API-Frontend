<?php

use Livewire\Component;
use App\Models\S3Config;
use App\Models\BackendConfig;
use Illuminate\Support\Facades\Cache;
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
    public $endpoint = '';
    public $bucket = '';
    public $directory = '';
    public $access_key_id = '';
    public $secret_access_key = '';
    public $is_active = true;
    public $max_size = 100;

    public $editingId = null;

    public function save()
    {
        $this->validate([
            'name' => 'required|string|max:255|regex:/^[a-z0-9-]+$/|unique:s3_configs,name,' . ($this->editingId ?: 'NULL'),
            'endpoint' => 'required|url|max:255',
            'bucket' => 'required|string|max:255',
            'directory' => 'nullable|string|max:255',
            'access_key_id' => 'required|string|max:255',
            'secret_access_key' => 'required|string|max:255',
            'max_size' => 'required|integer|min:1',
        ], [
            'name.regex' => 'Name must only contain lowercase letters, numbers, and hyphens (no spaces, uppercase, or special characters).',
            'name.unique' => 'This S3 uploader name is already in use.',
        ]);

        $endpoint = rtrim($this->endpoint, '/');
        $directory = $this->directory ? trim($this->directory, '/') : null;

        // Set all other configs to inactive if this config is set to active
        if ($this->is_active) {
            S3Config::where('id', '!=', $this->editingId)->update(['is_active' => false]);
        }

        $data = [
            'name' => $this->name,
            'endpoint' => $endpoint,
            'bucket' => $this->bucket,
            'directory' => $directory,
            'access_key_id' => $this->access_key_id,
            'secret_access_key' => $this->secret_access_key,
            'is_active' => $this->is_active,
            'max_size' => $this->max_size,
        ];

        if ($this->editingId) {
            $config = S3Config::find($this->editingId);
            $config->update($data);
            session()->flash('success', 'S3 Config berhasil diperbarui.');
        } else {
            S3Config::create($data);
            session()->flash('success', 'S3 Config baru berhasil ditambahkan.');
        }

        $this->resetFields();
    }

    public function edit($id)
    {
        $config = S3Config::find($id);
        if (!$config) return;

        $this->editingId = $config->id;
        $this->name = $config->name;
        $this->endpoint = $config->endpoint;
        $this->bucket = $config->bucket;
        $this->directory = $config->directory;
        $this->access_key_id = $config->access_key_id;
        $this->secret_access_key = $config->secret_access_key;
        $this->is_active = $config->is_active;
        $this->max_size = $config->max_size;
    }

    public function delete($id)
    {
        S3Config::destroy($id);
        session()->flash('success', 'S3 Config berhasil dihapus.');
    }

    public function resetFields()
    {
        $this->editingId = null;
        $this->name = '';
        $this->endpoint = '';
        $this->bucket = '';
        $this->directory = '';
        $this->access_key_id = '';
        $this->secret_access_key = '';
        $this->is_active = true;
        $this->max_size = 100;
    }

    public function refreshS3Cache()
    {
        try {
            $configs = S3Config::all();
            foreach ($configs as $config) {
                Cache::forget('s3_config_' . $config->name);
            }
            BackendConfig::clearSwaggerCache();
            session()->flash('success', 'S3 configurations and uploader route cache flushed successfully.');
        } catch (\Exception $e) {
            session()->flash('error', 'Failed to refresh S3 cache: ' . $e->getMessage());
        }
    }
};
?>

<div class="space-y-6">
    <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-800 dark:text-white font-cute">S3 configurations</h2>
            <p class="text-xs text-slate-400 mt-1">Configure S3 storage providers to handle file uploads directly on the frontend</p>
        </div>
        <button wire:click="refreshS3Cache"
            wire:loading.attr="disabled"
            class="px-4 py-2 text-xs font-bold rounded-xl bg-pink-500 hover:bg-pink-600 text-white transition-all shadow-md shadow-pink-500/10 inline-flex items-center gap-2 cursor-pointer self-start sm:self-auto disabled:opacity-50">
            <i class="fas fa-sync-alt" wire:loading.class="fa-spin"></i>
            <span>Refresh S3 Cache</span>
        </button>
    </div>

    <!-- Alert Notifications -->
    @if (session()->has('success'))
        <div x-data x-init="showToast('Success!', '{{ session('success') }}', 'success')"></div>
    @endif
    @if (session()->has('error'))
        <div x-data x-init="showToast('Error!', '{{ session('error') }}', 'error')"></div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <!-- Form Panel -->
        <div class="bg-white dark:bg-[#181a24] border border-slate-200 dark:border-[#202230] p-6 rounded-3xl shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider mb-2 font-cute">
                {{ $editingId ? 'Edit S3 Config' : 'Add S3 Provider' }}
            </h3>

            <form wire:submit.prevent="save" class="space-y-4">
                <!-- Provider Name -->
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Provider / Route Name</label>
                    <input type="text" wire:model.defer="name"
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                        placeholder="e.g. ryzumicdn (lowercase, no spaces)">
                    <p class="text-[9px] text-slate-400 dark:text-slate-500 mt-1">Route endpoint will be: <code class="text-pink-500 font-bold">/api/uploader/{name}</code></p>
                    @error('name') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <!-- Endpoint URL -->
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">S3 Endpoint URL</label>
                    <input type="text" wire:model.defer="endpoint"
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                        placeholder="e.g. https://s3.us-west-004.backblazeb2.com">
                    @error('endpoint') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <!-- Bucket -->
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Bucket Name</label>
                    <input type="text" wire:model.defer="bucket"
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                        placeholder="e.g. ryzumi-temp">
                    @error('bucket') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <!-- Directory / Prefix -->
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Directory Prefix (Optional)</label>
                    <input type="text" wire:model.defer="directory"
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                        placeholder="e.g. ryzumi-api">
                    @error('directory') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <!-- Access Key ID -->
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Access Key ID</label>
                    <input type="text" wire:model.defer="access_key_id"
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                        placeholder="Enter S3 Access Key ID">
                    @error('access_key_id') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <!-- Secret Access Key -->
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Secret Access Key</label>
                    <input type="password" wire:model.defer="secret_access_key"
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                        placeholder="Enter S3 Secret Access Key">
                    @error('secret_access_key') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <!-- Max File Size -->
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Max File Size (MB)</label>
                    <input type="number" wire:model.defer="max_size" min="1"
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                        placeholder="e.g. 100">
                    @error('max_size') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <!-- Active Toggle -->
                <div class="flex items-center gap-3 pt-2">
                    <input type="checkbox" id="is_active" wire:model="is_active"
                        class="w-4 h-4 rounded text-pink-500 focus:ring-pink-500/20 border-slate-300 dark:border-slate-800 bg-slate-50 dark:bg-[#11131e]">
                    <label for="is_active" class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider select-none cursor-pointer">Set as Active Provider</label>
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit"
                        class="flex-1 py-2.5 rounded-xl bg-pink-500 hover:bg-pink-600 text-white font-bold text-xs shadow-md shadow-pink-500/10 transition-all cursor-pointer">
                        {{ $editingId ? 'Update Provider' : 'Add Provider' }}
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
            <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider mb-6 font-cute">Configured S3 Providers</h3>

            <div class="overflow-x-auto border border-slate-100 dark:border-[#202230]/50 rounded-2xl">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-[#11131e] text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-[#202230]/50">
                        <tr class="text-[9px] font-bold uppercase tracking-widest">
                            <th class="py-3.5 px-4">Provider Details</th>
                            <th class="py-3.5 px-4">Bucket & Prefix</th>
                            <th class="py-3.5 px-4">Endpoint & Credentials</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody wire:key="s3-tbody-page-{{ $this->getPage('page') }}" class="divide-y divide-slate-100 dark:divide-[#202230] text-xs page-transition">
                        @php
                            $configs = S3Config::paginate($this->perPage, ['*'], 'page', $this->getPage('page'));
                        @endphp
                        @forelse ($configs as $config)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/10 transition-colors">
                                <td class="py-3.5 px-3">
                                    <span class="font-bold text-slate-700 dark:text-slate-200 block">{{ $config->name }}</span>
                                    <div class="text-[9px] text-pink-500 dark:text-pink-400 font-mono select-all">/api/uploader/{{ $config->name }}</div>
                                </td>
                                <td class="py-3.5 px-3 text-slate-600 dark:text-slate-300 space-y-1">
                                    <div><span class="font-bold">Bucket:</span> {{ $config->bucket }}</div>
                                    @if($config->directory)
                                        <div class="text-[10px] text-slate-400"><span class="font-bold">Prefix:</span> {{ $config->directory }}</div>
                                    @endif
                                    <div class="text-[10px] text-slate-500"><span class="font-bold">Max Size:</span> {{ $config->max_size }} MB</div>
                                </td>
                                <td class="py-3.5 px-3 text-slate-400 font-mono text-[10px] space-y-1">
                                    <div class="select-all">{{ $config->endpoint }}</div>
                                    <div class="text-[9px] text-slate-400 dark:text-slate-500">
                                        <span class="bg-slate-100 dark:bg-slate-800 px-1 py-0.5 rounded">
                                            ID: {{ substr($config->access_key_id, 0, 8) }}***
                                        </span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3">
                                    @if ($config->is_active)
                                        <span class="px-2 py-0.5 rounded-md text-[8px] font-bold bg-pink-100 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 border border-pink-200 dark:border-pink-500/30">ACTIVE</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-md text-[8px] font-bold bg-slate-100 dark:bg-[#202230] text-slate-500 dark:text-slate-500 border border-slate-200 dark:border-transparent">STANDBY</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button wire:click="edit({{ $config->id }})" title="Edit"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-500 dark:text-slate-400 transition-colors cursor-pointer">
                                            <i class="fas fa-edit text-[10px]"></i>
                                        </button>
                                        <button @click="Swal.fire({
                                                title: 'Delete S3 Config?',
                                                text: 'Are you sure you want to delete this S3 provider configuration?',
                                                icon: 'warning',
                                                showCancelButton: true,
                                                background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                                                color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
                                                confirmButtonColor: '#f43f5e',
                                                cancelButtonColor: '#64748b',
                                                confirmButtonText: 'Yes, delete provider'
                                            }).then((result) => {
                                                if (result.isConfirmed) {
                                                    $wire.delete({{ $config->id }});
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
                                <td colspan="5" class="py-6 text-center text-slate-400 dark:text-slate-600 italic">No S3 configurations found. Add one on the left.</td>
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
                    {{ $configs->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
