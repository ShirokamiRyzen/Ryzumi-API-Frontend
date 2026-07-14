<?php

use Livewire\Component;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

new class extends Component
{
    public $username = '';
    public $email = '';
    public $phone = '';
    public $role = 2;

    public function save()
    {
        $this->validate([
            'username' => ['required', 'string', 'min:4', 'max:255', 'regex:/^[a-z0-9._-]+$/', 'unique:users,username'],
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => ['required', 'string', 'regex:/^08\d{7,}$/', 'unique:users,phone'],
            'role' => 'required|in:1,2',
        ], [
            'username.regex' => 'Username may only contain lowercase letters, numbers, dots, hyphens, and underscores.',
            'phone.regex' => 'Phone number format must start with 08 and contain at least 9 digits.',
        ]);

        // Auto generate password
        $password = Str::random(12);

        $defaultPlan = \App\Models\Plan::where('is_default', true)->first();

        // Create User
        $user = User::create([
            'username' => strtolower($this->username),
            'email' => $this->email,
            'phone' => $this->phone,
            'password' => Hash::make($password),
            'role' => $this->role,
            'must_change_password' => true, // Flag first login check
            'plan_id' => $defaultPlan ? $defaultPlan->id : null,
        ]);

        // Send email with credentials via SMTP
        try {
            Mail::raw(
                "Halo {$user->username},\n\n" .
                "Akun Anda di Ryzumi API telah berhasil dibuat oleh Administrator.\n\n" .
                "Berikut adalah detail kredensial login Anda:\n" .
                "Username: {$user->username}\n" .
                "Email: {$user->email}\n" .
                "Password Sementara: {$password}\n\n" .
                "Demi keamanan, Anda wajib mengubah password sementara ini pada login pertama Anda.\n" .
                "Link Login: " . url('/login') . "\n\n" .
                "Terima kasih,\nTim Ryzumi API",
                function ($message) use ($user) {
                    $message->to($user->email)
                        ->subject('Kredensial Akun Baru - Ryzumi API');
                }
            );
        } catch (\Exception $e) {
            Log::error('Gagal mengirim email kredensial via SMTP: ' . $e->getMessage());
            // Flash warning to admin, but keep the user created
            session()->flash('warning', 'Akun berhasil dibuat dengan password sementara: "' . $password . '", namun gagal mengirim email SMTP. Catat password ini!');
        }

        if (!session()->has('warning')) {
            session()->flash('user_success', 'Pengguna berhasil dibuat dan kredensial dikirim via email.');
        }

        return redirect()->route('dashboard.users');
    }
};
?>

<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center justify-between mb-4">
        <a href="/dashboard/users" wire:navigate
            class="px-4 py-2 rounded-xl bg-white dark:bg-[#181a24] hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold transition-all text-xs flex items-center gap-2 border border-slate-200 dark:border-transparent cursor-pointer shadow-sm">
            <i class="fas fa-arrow-left"></i> Back to Users List
        </a>
        <h3 class="text-sm font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-widest font-sans">Create Profile</h3>
    </div>

    <div class="glass-card-static p-6 md:p-8 rounded-[2rem] shadow-sm relative overflow-hidden">
        <div class="mb-6">
            <h2 class="text-xl font-extrabold text-slate-800 dark:text-white font-cute">Add New User Account</h2>
            <p class="text-xs text-slate-400 mt-1">Create a new developer or administrator account. A secure temporary password will be auto-generated and sent via email.</p>
        </div>

        <form wire:submit.prevent="save" class="space-y-5">
            <!-- Username Input -->
            <div class="space-y-2">
                <label for="username" class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Username</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 dark:text-slate-600">
                        <i class="fas fa-user"></i>
                    </div>
                    <input type="text" id="username" wire:model.defer="username"
                        class="w-full pl-11 pr-4 py-3 rounded-2xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] focus:border-pink-500 dark:focus:border-pink-500 focus:ring-1 focus:ring-pink-500/20 text-slate-700 dark:text-slate-200 text-xs transition-all outline-none font-semibold"
                        placeholder="Enter username (min 4 characters)">
                </div>
                @error('username') <span class="text-rose-500 text-[10px] font-semibold block mt-1">{{ $message }}</span> @enderror
            </div>

            <!-- Email Input -->
            <div class="space-y-2">
                <label for="email" class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Email Address</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 dark:text-slate-600">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <input type="email" id="email" wire:model.defer="email"
                        class="w-full pl-11 pr-4 py-3 rounded-2xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] focus:border-pink-500 dark:focus:border-pink-500 focus:ring-1 focus:ring-pink-500/20 text-slate-700 dark:text-slate-200 text-xs transition-all outline-none font-semibold"
                        placeholder="Enter email address">
                </div>
                @error('email') <span class="text-rose-500 text-[10px] font-semibold block mt-1">{{ $message }}</span> @enderror
            </div>

            <!-- Phone Input -->
            <div class="space-y-2">
                <label for="phone" class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">WhatsApp Phone Number</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 dark:text-slate-600">
                        <i class="fab fa-whatsapp text-emerald-500"></i>
                    </div>
                    <input type="text" id="phone" wire:model.defer="phone"
                        class="w-full pl-11 pr-4 py-3 rounded-2xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] focus:border-pink-500 dark:focus:border-pink-500 focus:ring-1 focus:ring-pink-500/20 text-slate-700 dark:text-slate-200 text-xs transition-all outline-none font-semibold"
                        placeholder="e.g. 08123456789">
                </div>
                @error('phone') <span class="text-rose-500 text-[10px] font-semibold block mt-1">{{ $message }}</span> @enderror
            </div>

            <!-- Role Selector -->
            <div class="space-y-2">
                <label for="role" class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">Account Role</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 dark:text-slate-600">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <select id="role" wire:model.defer="role"
                        class="w-full pl-11 pr-4 py-3 rounded-2xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] focus:border-pink-500 dark:focus:border-pink-500 focus:ring-1 focus:ring-pink-500/20 text-slate-700 dark:text-slate-200 text-xs transition-all outline-none font-semibold appearance-none">
                        <option value="2">User (Standard Access)</option>
                        <option value="1">Administrator (Full Access)</option>
                    </select>
                    <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none text-slate-400">
                        <i class="fas fa-chevron-down text-[10px]"></i>
                    </div>
                </div>
                @error('role') <span class="text-rose-500 text-[10px] font-semibold block mt-1">{{ $message }}</span> @enderror
            </div>

            <!-- Submit Button -->
            <div class="pt-4">
                <button type="submit"
                    wire:loading.attr="disabled"
                    wire:target="save"
                    class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-pink-500 to-rose-500 hover:from-pink-600 hover:to-rose-600 text-white font-bold text-xs shadow-md shadow-pink-500/10 hover:shadow-pink-500/30 transition-all duration-300 transform active:scale-95 cursor-pointer flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                    <span wire:loading.remove wire:target="save"><i class="fas fa-user-plus text-sm"></i> Create Account & Send Email</span>
                    <span wire:loading wire:target="save" class="inline-flex items-center gap-1.5">
                        <i class="fas fa-spinner fa-spin"></i> Processing...
                    </span>
                </button>
            </div>
        </form>
    </div>
</div>
