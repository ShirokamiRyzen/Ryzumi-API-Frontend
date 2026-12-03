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
};
?>

<div class="space-y-6">
    <div class="mb-4">
        <h2 class="text-xl font-extrabold text-slate-800 dark:text-white ">{{ __('Configure Amazon S3 CDN Bucket') }}</h2>
        <p class="text-xs text-slate-400 mt-1">{{ __('Set up S3 storage credentials for CDN uploads.') }}</p>
    </div>

    <!-- Alert Notifications -->
    @if (session()->has('success'))
        <div class="hidden" wire:key="flash-s3-success-{{ \Illuminate\Support\Str::uuid() }}" x-data x-init="window.showToast(@js(__('Success!')), @js(session('success')), 'success')"></div>
    @endif
    @if (session()->has('error'))
        <div class="hidden" wire:key="flash-s3-error-{{ \Illuminate\Support\Str::uuid() }}" x-data x-init="window.showToast(@js(__('Error!')), @js(session('error')), 'error')"></div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <!-- Form Panel -->
        <div class="bg-white dark:bg-card border border-slate-200 dark:border-border p-6 rounded-lg shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider mb-2 ">
                {{ $editingId ? __('Edit S3 Config') : __('Configure Amazon S3 CDN Bucket') }}
            </h3>

            <form wire:submit.prevent="save" class="space-y-4">
                <!-- Provider Name -->
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ __('NODE NAME') }}</label>
                    <input type="text" wire:model.defer="name"
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                        placeholder="e.g. ryzumicdn (lowercase, no spaces)">
                    <p class="text-[9px] text-slate-400 dark:text-slate-500 mt-1">Route endpoint will be: <code class="text-rose-500 font-bold">/api/uploader/{name}</code></p>
                    @error('name') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <!-- Endpoint URL -->
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ __('CDN URL') }}</label>
                    <input type="text" wire:model.defer="endpoint"
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                        placeholder="e.g. http://127.0.0.1:9000 (RustFS) or https://s3.example.com">
                    @error('endpoint') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <!-- Bucket -->
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ __('S3 BUCKET') }}</label>
                    <input type="text" wire:model.defer="bucket"
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                        placeholder="e.g. ryzumi-temp">
                    @error('bucket') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <!-- Directory / Folder (Optional) -->
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ __('FOLDER / DIRECTORY') }} <span class="text-[9px] font-normal text-slate-400 lowercase">({{ __('optional') }})</span></label>
                    <input type="text" wire:model.defer="directory"
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                        placeholder="e.g. uploads (leave empty for bucket root)">
                    @error('directory') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <!-- Access Key ID -->
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ __('ACCESS KEY') }}</label>
                    <input type="text" wire:model.defer="access_key_id"
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                        placeholder="Enter S3 Access Key ID">
                    @error('access_key_id') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <!-- Secret Access Key -->
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ __('SECRET KEY') }}</label>
                    <input type="password" wire:model.defer="secret_access_key"
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                        placeholder="Enter S3 Secret Access Key">
                    @error('secret_access_key') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <!-- Max File Size -->
                <div class="space-y-1">
                    <label class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ __('LIMITS') }} (MB)</label>
                    <input type="number" wire:model.defer="max_size" min="1"
                        class="w-full px-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-rose-500 transition-all font-semibold"
                        placeholder="e.g. 100">
                    @error('max_size') <span class="text-rose-500 text-[9px] font-semibold block mt-0.5">{{ $message }}</span> @enderror
                </div>

                <!-- Active Toggle -->
                <div class="flex items-center gap-3 pt-2">
                    <input type="checkbox" id="is_active" wire:model="is_active"
                        class="w-4 h-4 rounded text-rose-500 focus:ring-rose-500/20 border-slate-300 dark:border-border bg-slate-50 dark:bg-muted/50">
                    <label for="is_active" class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider select-none cursor-pointer">{{ __('Active') }}</label>
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit"
                        class="flex-1 py-2.5 rounded-xl bg-primary hover:bg-rose-700 dark:hover:bg-rose-500 text-white font-bold text-xs shadow-md shadow-pink-500/10 transition-all cursor-pointer">
                        {{ $editingId ? __('Save Changes') : __('Save') }}
                    </button>
                    @if ($editingId)
                        <button type="button" wire:click="resetFields"
                            class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-border text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-accent font-bold text-xs transition-all cursor-pointer">
                            {{ __('Cancel') }}
                        </button>
                    @endif
                </div>
            </form>
        </div>

        <!-- Table Panel -->
        <div class="lg:col-span-2 bg-white dark:bg-card border border-slate-200 dark:border-border p-6 rounded-lg shadow-sm overflow-hidden">
            <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider mb-6 ">{{ __('S3 Config') }}</h3>

            <div class="overflow-x-auto border border-slate-100 dark:border-border/60 rounded-lg">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-muted/50 text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-border/60">
                        <tr class="text-[9px] font-bold uppercase tracking-widest">
                            <th class="py-3.5 px-4">{{ __('NODE NAME') }}</th>
                            <th class="py-3.5 px-4">{{ __('S3 BUCKET') }}</th>
                            <th class="py-3.5 px-4">{{ __('CDN URL') }}</th>
                            <th class="py-3.5 px-4">{{ __('STATUS') }}</th>
                            <th class="py-3.5 px-4 text-right">{{ __('ACTIONS') }}</th>
                        </tr>
                    </thead>
                    <tbody wire:key="s3-tbody-page-{{ $this->getPage('page') }}" class="divide-y divide-slate-100 dark:divide-border text-xs page-transition">
                        @php
                            $configs = S3Config::paginate($this->perPage, ['*'], 'page', $this->getPage('page'));
                        @endphp
                        @forelse ($configs as $config)
                            <tr wire:key="s3-row-{{ $config->id }}" class="hover:bg-slate-50/50 dark:hover:bg-muted/40 transition-colors">
                                <td class="py-3.5 px-3">
                                    <span class="font-bold text-slate-700 dark:text-slate-200 block">{{ $config->name }}</span>
                                    <div class="text-[9px] text-rose-500 dark:text-rose-400 font-mono select-all">/api/uploader/{{ $config->name }}</div>
                                </td>
                                <td class="py-3.5 px-3 text-slate-600 dark:text-slate-300 space-y-1">
                                    <div><span class="font-bold">Bucket:</span> {{ $config->bucket }}</div>
                                    @if($config->directory)
                                        <div class="text-[10px] text-slate-400"><span class="font-bold">Folder:</span> {{ $config->directory }}</div>
                                    @endif
                                    <div class="text-[10px] text-slate-500"><span class="font-bold">Max Size:</span> {{ $config->max_size }} MB</div>
                                </td>
                                <td class="py-3.5 px-3 text-slate-400 font-mono text-[10px] space-y-1">
                                    <div class="select-all">{{ $config->endpoint }}</div>
                                    <div class="text-[9px] text-slate-400 dark:text-slate-500">
                                        <span class="bg-slate-100 dark:bg-muted px-1 py-0.5 rounded">
                                            ID: {{ substr($config->access_key_id, 0, 8) }}***
                                        </span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3">
                                    @if ($config->is_active)
                                        <span class="px-2 py-0.5 rounded-md text-[8px] font-bold bg-rose-500/10 dark:bg-rose-600/10 text-rose-600 dark:text-rose-400 border border-rose-500/25 dark:border-rose-500/30">ACTIVE</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-md text-[8px] font-bold bg-slate-100 dark:bg-muted text-slate-500 dark:text-slate-500 border border-slate-200 dark:border-transparent">STANDBY</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button wire:click="edit({{ $config->id }})" title="Edit Provider"
                                            class="w-8 h-8 rounded-lg border border-slate-200 dark:border-border text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-accent transition-all cursor-pointer inline-flex items-center justify-center">
                                            <i class="fas fa-edit text-xs"></i>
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
                                            title="Delete Provider"
                                            class="w-8 h-8 rounded-lg bg-rose-500/10 hover:bg-rose-500 text-rose-500 hover:text-white border border-rose-500/30 transition-all cursor-pointer inline-flex items-center justify-center">
                                            <i class="fas fa-trash text-xs"></i>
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
            <div class="flex flex-col sm:flex-row justify-between items-center gap-4 mt-6 pt-4 border-t border-slate-100 dark:border-border">
                <div class="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                    <span>Show</span>
                    <select wire:model.live="perPage" class="px-2 py-1.5 rounded-xl bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border text-slate-700 dark:text-slate-200 outline-none focus:border-rose-500 transition-all font-semibold cursor-pointer">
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
