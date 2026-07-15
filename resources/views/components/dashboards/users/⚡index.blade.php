<?php

use Livewire\Component;
use App\Models\User;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public $perPage = 10;
    public $searchQuery = '';

    public function updatingSearchQuery()
    {
        $this->resetPage();
    }

    public function updatedPerPage()
    {
        $this->resetPage();
    }
    public function deleteUser($userId)
    {
        if (auth()->user()->role != 1) return;
        
        $usr = User::find($userId);
        if (!$usr) return;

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
    <div class="glass-card-static p-6 md:p-8 rounded-[2rem] shadow-sm overflow-hidden">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
            <div>
                <h3 class="text-lg font-extrabold text-slate-800 dark:text-white font-cute">User Management</h3>
                <p class="text-xs text-slate-400 mt-1">View, adjust roles, and remove users from the platform database</p>
            </div>
            <a href="/dashboard/users/add" wire:navigate
                class="px-4 py-2 rounded-xl bg-pink-500 hover:bg-pink-600 text-white font-bold transition-all text-xs flex items-center gap-2 cursor-pointer shadow-md shadow-pink-500/10 hover:shadow-pink-500/20">
                <i class="fas fa-plus"></i> Add New User
            </a>
        </div>

        <!-- Search Control -->
        <div class="relative mb-6">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 pointer-events-none">
                <i class="fas fa-search text-xs"></i>
            </span>
            <input type="text" wire:model.live="searchQuery"
                class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                placeholder="Search by username, email, phone, or User ID...">
        </div>

        @if (session()->has('user_success'))
            <div class="p-4 mb-6 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900/50 text-emerald-600 dark:text-emerald-300 text-xs font-semibold">
                <i class="fas fa-check-circle mr-1"></i> {{ session('user_success') }}
            </div>
        @endif

        @if (session()->has('warning'))
            <div class="p-4 mb-6 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/50 text-amber-600 dark:text-amber-500 text-xs font-semibold">
                <i class="fas fa-exclamation-triangle mr-1"></i> {!! session('warning') !!}
            </div>
        @endif

        @if (session()->has('user_error'))
            <div class="p-4 mb-6 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900/50 text-rose-600 dark:text-rose-400 text-xs font-semibold">
                <i class="fas fa-times-circle mr-1"></i> {{ session('user_error') }}
            </div>
        @endif

        <!-- Responsive Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 dark:border-[#202230] text-slate-400 text-[10px] font-bold uppercase tracking-widest">
                        <th class="py-4 px-4">User</th>
                        <th class="py-4 px-4">Email</th>
                        <th class="py-4 px-4">Phone</th>
                        <th class="py-4 px-4">Role</th>
                        <th class="py-4 px-4">Joined Date</th>
                        <th class="py-4 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#202230] text-xs">
                    @php
                        $query = User::query();
                        if ($searchQuery) {
                            $q = $searchQuery;
                            $query->where(function($sub) use ($q) {
                                $sub->where('username', 'like', '%' . $q . '%')
                                    ->orWhere('email', 'like', '%' . $q . '%')
                                    ->orWhere('phone', 'like', '%' . $q . '%')
                                    ->orWhere('id', 'like', $q . '%');
                            });
                        }
                        $users = $query->paginate($this->perPage, ['*'], 'page', $this->getPage('page'));
                    @endphp
                    @foreach ($users as $usr)
                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/10 transition-colors">
                            <td class="py-4 px-4 font-bold text-slate-700 dark:text-slate-200 flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-lg bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 flex items-center justify-center font-bold font-cute">
                                    {{ strtoupper(substr($usr->username, 0, 2)) }}
                                </div>
                                <span>{{ $usr->username }}</span>
                            </td>
                            <td class="py-4 px-4 text-slate-500 dark:text-slate-400">
                                <span class="inline-flex items-center gap-1.5">
                                    {{ $usr->email }}
                                    @if ($usr->email_verified_at)
                                        <i class="fas fa-check-circle text-emerald-500 text-[10px]" title="Verified"></i>
                                    @else
                                        <i class="fas fa-times-circle text-slate-300 dark:text-slate-600 text-[10px]" title="Not verified"></i>
                                    @endif
                                </span>
                            </td>
                            <td class="py-4 px-4 text-slate-500 dark:text-slate-400 font-semibold">{{ $usr->phone ?? '-' }}</td>
                            <td class="py-4 px-4">
                                @if ($usr->role == 1)
                                    <span class="px-2 py-0.5 rounded-md text-[9px] font-bold bg-pink-100 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 border border-pink-200 dark:border-pink-500/30">ADMIN</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-md text-[9px] font-bold bg-indigo-100 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-500/30">USER</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-slate-400">{{ $usr->created_at->format('d M Y') }}</td>
                            <td class="py-4 px-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <!-- Edit Action -->
                                    @if ($usr->role != 1 || $usr->id == auth()->id())
                                        <a href="/dashboard/users/edit/{{ $usr->id }}" wire:navigate
                                            class="px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors text-[10px] font-bold text-slate-600 dark:text-slate-300 cursor-pointer">
                                            Edit
                                        </a>
                                    @else
                                        <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 px-2.5 py-1.5 italic bg-slate-50 dark:bg-[#181a24] rounded-lg border border-slate-200 dark:border-transparent select-none">
                                            <i class="fas fa-lock text-[8px] mr-1"></i> Protected
                                        </span>
                                    @endif

                                    <!-- Delete Action -->
                                    @if ($usr->role == 2)
                                        <button wire:click="deleteUser({{ $usr->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="deleteUser({{ $usr->id }})"
                                            class="px-2.5 py-1.5 rounded-lg bg-red-50 dark:bg-red-950/20 text-red-600 dark:text-red-400 border border-red-100 dark:border-red-900/30 hover:bg-red-100 transition-colors text-[10px] font-bold cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center gap-1">
                                            <span wire:loading.remove wire:target="deleteUser({{ $usr->id }})">Delete</span>
                                            <span wire:loading wire:target="deleteUser({{ $usr->id }})" class="inline-flex items-center gap-1">
                                                <i class="fas fa-spinner fa-spin"></i>
                                            </span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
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
                {{ $users->links() }}
            </div>
        </div>
    </div>
</div>
