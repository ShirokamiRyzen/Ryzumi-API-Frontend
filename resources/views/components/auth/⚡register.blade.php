<?php

use Livewire\Component;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

new class extends Component
{
    public $username = '';
    public $email = '';
    public $phone = '';
    public $password = '';
    public $password_confirmation = '';
    public $turnstileResponse = '';

    protected function rules()
    {
        return [
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9._-]+$/', 'unique:users,username'],
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => ['required', 'string', 'regex:/^08\d{7,}$/', 'unique:users,phone'],
            'password' => 'required|string|min:6|confirmed',
            'turnstileResponse' => ['required', function ($attribute, $value, $fail) {
                if (empty($value)) {
                    $fail('Please complete the Turnstile challenge.');
                    return;
                }

                $response = Http::asForm()->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => config('services.turnstile.secret'),
                    'response' => $value,
                    'remoteip' => request()->ip(),
                ]);

                if (!$response->json('success')) {
                    $fail('Turnstile verification failed. Please try again.');
                }
            }],
        ];
    }

    protected $messages = [
        'username.regex' => 'Username may only contain lowercase letters, numbers, dots, hyphens, and underscores.',
        'phone.regex' => 'Phone number format must start with 08 and have at least 9 digits.',
        'turnstileResponse.required' => 'Please complete the Turnstile challenge.',
    ];

    public function submit()
    {
        try {
            $this->validate();
        } catch (ValidationException $e) {
            $this->dispatch('reset-turnstile');
            throw $e;
        }

        $user = User::create([
            'username' => strtolower($this->username),
            'email' => $this->email,
            'phone' => $this->phone,
            'password' => Hash::make($this->password),
            'role' => 2, // default is 2 (user)
            'plan_id' => null, // No default plan assigned before email verification
        ]);

        event(new \Illuminate\Auth\Events\Registered($user));

        Auth::login($user);

        return $this->redirect(route('dashboard'), navigate: true);
    }
};
?>

<div class="relative min-h-[100dvh] flex flex-col items-center justify-center pt-24 pb-12">
    <div class="w-full max-w-xl mx-auto px-4">
        <!-- Back to Home -->
        <div class="mb-6 text-center sm:text-left">
            <a href="/" wire:navigate class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-pink-500 dark:text-pink-400 hover:underline">
                <i class="fas fa-arrow-left"></i> {{ __('Back to Landing Page') }}
            </a>
        </div>

        <!-- Skeuomorphic Card Form -->
        <div class="skeuo-card p-8 sm:p-10 rounded-lg shadow-2xl relative overflow-hidden">
            <div class="text-center mb-8">
                <h2 class="text-3xl font-black text-slate-900 dark:text-white font-cute">{{ __('Join Us!') }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-2 font-medium">{{ __('Create your Ryzumi developer account') }}</p>
            </div>

            <!-- Form -->
            <form wire:submit="submit" class="space-y-5">
                <!-- Username -->
                <div>
                    <label for="username" class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('Username') }}</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                            <i class="fas fa-user"></i>
                        </span>
                        <input type="text" id="username" wire:model="username"
                            class="w-full pl-11 pr-4 py-3 rounded-lg bg-white/60 dark:bg-slate-900/60 border border-slate-300 dark:border-slate-700/80 focus:border-pink-500 focus:ring-1 focus:ring-pink-500 text-sm outline-none transition-all dark:text-white"
                            placeholder="{{ __('Enter username') }}" required>
                    </div>
                    @error('username')
                        <span class="text-xs text-rose-500 mt-1 block font-semibold">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Email -->
                <div>
                    <label for="email" class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('Email Address') }}</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <input type="email" id="email" wire:model="email"
                            class="w-full pl-11 pr-4 py-3 rounded-lg bg-white/60 dark:bg-slate-900/60 border border-slate-300 dark:border-slate-700/80 focus:border-pink-500 focus:ring-1 focus:ring-pink-500 text-sm outline-none transition-all dark:text-white"
                            placeholder="{{ __('Enter email address') }}" required>
                    </div>
                    @error('email')
                        <span class="text-xs text-rose-500 mt-1 block font-semibold">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Phone -->
                <div>
                    <label for="phone" class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('WhatsApp Phone Number') }}</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                            <i class="fab fa-whatsapp text-emerald-500"></i>
                        </span>
                        <input type="text" id="phone" wire:model="phone"
                            class="w-full pl-11 pr-4 py-3 rounded-lg bg-white/60 dark:bg-slate-900/60 border border-slate-300 dark:border-slate-700/80 focus:border-pink-500 focus:ring-1 focus:ring-pink-500 text-sm outline-none transition-all dark:text-white"
                            placeholder="e.g. 08123456789" required>
                    </div>
                    @error('phone')
                        <span class="text-xs text-rose-500 mt-1 block font-semibold">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Password -->
                <div>
                    <label for="password" class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('Password') }}</label>
                    <div x-data="{ show: false }" class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <i class="fas fa-lock"></i>
                        </div>
                        <input :type="show ? 'text' : 'password'" id="password" wire:model="password"
                            class="w-full pl-10 pr-10 py-3 rounded-lg bg-white/60 dark:bg-slate-900/60 border border-slate-300 dark:border-slate-700/80 focus:border-pink-500 focus:ring-1 focus:ring-pink-500 text-sm outline-none transition-all dark:text-white"
                            placeholder="••••••••" required>
                        <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center">
                            <button type="button" @click="show = !show" class="btn-pass-toggle text-slate-400 hover:text-pink-500 focus:outline-none p-1 cursor-pointer">
                                <i class="fas" :class="show ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                    </div>
                    @error('password')
                        <span class="text-xs text-rose-500 mt-1 block font-semibold">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Confirm Password -->
                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('Confirm Password') }}</label>
                    <div x-data="{ show: false }" class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <i class="fas fa-check-double"></i>
                        </div>
                        <input :type="show ? 'text' : 'password'" id="password_confirmation" wire:model="password_confirmation"
                            class="w-full pl-10 pr-10 py-3 rounded-lg bg-white/60 dark:bg-slate-900/60 border border-slate-300 dark:border-slate-700/80 focus:border-pink-500 focus:ring-1 focus:ring-pink-500 text-sm outline-none transition-all dark:text-white"
                            placeholder="••••••••" required>
                        <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center">
                            <button type="button" @click="show = !show" class="btn-pass-toggle text-slate-400 hover:text-pink-500 focus:outline-none p-1 cursor-pointer">
                                <i class="fas" :class="show ? 'fa-eye-slash' : 'fa-eye'"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Turnstile Widget -->
                <div class="flex flex-col items-center justify-center py-2" wire:ignore id="turnstile-container">
                    <div id="cf-turnstile-widget"></div>
                    @error('turnstileResponse')
                        <span class="text-xs text-rose-500 mt-1 block font-semibold">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Submit Button -->
                <div class="pt-2">
                    <button type="submit" wire:loading.attr="disabled"
                        class="w-full py-3.5 rounded-lg btn-skeuo-primary text-white font-extrabold shadow-lg transition-all duration-300 cursor-pointer disabled:opacity-75 disabled:cursor-not-allowed uppercase tracking-wider text-xs">
                        <span wire:loading.remove wire:target="submit">
                            {{ __('Register Account') }} <i class="fas fa-user-plus ml-2"></i>
                        </span>
                        <span wire:loading wire:target="submit" class="flex items-center justify-center gap-2">
                            <i class="fas fa-circle-notch fa-spin"></i> {{ __('Processing...') }}
                        </span>
                    </button>
                </div>
            </form>

            <div class="mt-8 text-center border-t border-slate-200/60 dark:border-slate-800 pt-6">
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                    {{ __('Already have an account?') }} 
                    <a href="/login" wire:navigate class="text-pink-500 dark:text-pink-400 font-bold hover:underline">{{ __('Log in here') }}</a>
                </p>
            </div>
        </div>
    </div>
</div>

@script
<script>
    let widgetId = null;

    function renderTurnstile() {
        const element = document.getElementById('cf-turnstile-widget');
        if (!element) return;

        if (window.turnstile) {
            if (widgetId !== null) {
                try {
                    window.turnstile.remove(widgetId);
                } catch (e) {}
            }
            widgetId = window.turnstile.render(element, {
                sitekey: "{{ config('services.turnstile.site_key') }}",
                theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light',
                callback: function(token) {
                    $wire.set('turnstileResponse', token);
                },
                'expired-callback': function() {
                    $wire.set('turnstileResponse', '');
                },
                'error-callback': function() {
                    $wire.set('turnstileResponse', '');
                }
            });
        } else {
            setTimeout(renderTurnstile, 100);
        }
    }

    renderTurnstile();

    const observer = new MutationObserver(() => {
        renderTurnstile();
    });
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

    $wire.on('reset-turnstile', () => {
        if (window.turnstile && widgetId !== null) {
            window.turnstile.reset(widgetId);
        }
    });
</script>
@endscript