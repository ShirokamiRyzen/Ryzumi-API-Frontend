<?php

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

new class extends Component {
    public $login = '';
    public $password = '';
    public $remember = false;
    public $turnstileResponse = '';

    protected function rules()
    {
        return [
            'login' => 'required|string',
            'password' => 'required|string',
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
        'turnstileResponse.required' => 'Please complete the Turnstile challenge.',
    ];

    public function submit()
    {
        try {
            $this->validate();
        } catch (ValidationException $e) {
            $this->turnstileResponse = '';
            $this->dispatch('reset-turnstile');
            throw $e;
        }

        $fieldType = 'username';
        if (filter_var($this->login, FILTER_VALIDATE_EMAIL)) {
            $fieldType = 'email';
        } elseif (is_numeric($this->login)) {
            $fieldType = 'phone';
        }

        if (Auth::attempt([$fieldType => $this->login, 'password' => $this->password], $this->remember)) {
            $user = Auth::user();
            if ($user->is_suspended) {
                Auth::logout();
                $msg = 'Your account has been suspended.';
                if ($user->suspended_note) {
                    $msg .= ' Reason: ' . $user->suspended_note;
                }
                $this->addError('login', $msg);
                $this->turnstileResponse = '';
                $this->dispatch('reset-turnstile');
                return;
            }
            session()->regenerate();
            return $this->redirect(route('dashboard'), navigate: true);
        }

        $this->addError('login', 'Username/Email/Phone or Password is incorrect.');
        $this->turnstileResponse = '';
        $this->dispatch('reset-turnstile');
    }
};
?>

<div class="relative min-h-[100dvh] flex flex-col items-center justify-center pt-24 pb-12">
    <div class="w-full max-w-xl mx-auto px-4">
        <!-- Back to Home -->
        <div class="mb-6 text-center sm:text-left">
            <a href="/" wire:navigate
                class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-pink-500 dark:text-pink-400 hover:underline">
                <i class="fas fa-arrow-left"></i> {{ __('Back to Landing Page') }}
            </a>
        </div>

        <!-- Suspended Warning Alert -->
        @error('login')
            @if(str_contains($message, 'suspended'))
                <div
                    class="mb-6 p-4 rounded-lg skeuo-card border border-rose-500/30 text-rose-600 dark:text-rose-400 text-xs font-semibold backdrop-blur-md shadow-xl flex gap-3 items-center">
                    <div
                        class="w-8 h-8 rounded-lg bg-rose-500/20 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                        <i class="fas fa-circle-exclamation text-sm"></i>
                    </div>
                    <div class="space-y-0.5 text-left">
                        <span class="font-bold block uppercase tracking-wider text-[9px] text-rose-500">{{ __('Access Restricted') }}</span>
                        <span class="text-slate-700 dark:text-slate-300 leading-relaxed text-[11px] block">{{ $message }}</span>
                    </div>
                </div>
            @endif
        @enderror

        <!-- Skeuomorphic Card Form -->
        <div class="skeuo-card p-8 sm:p-10 rounded-lg shadow-2xl relative overflow-hidden">
            <div class="text-center mb-8">
                <h2 class="text-3xl font-black text-slate-900 dark:text-white font-cute">{{ __('Welcome Back!') }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-2 font-medium">{{ __('Log in to access your developer dashboard') }}</p>
            </div>

            <!-- Form -->
            <form wire:submit="submit" class="space-y-6">
                <!-- Username / Email / Phone Field -->
                <div>
                    <label for="login"
                        class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('Username, Email, or Phone Number') }}</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                            <i class="fas fa-user"></i>
                        </span>
                        <input type="text" id="login" wire:model="login"
                            class="w-full pl-11 pr-4 py-3 rounded-lg bg-white/60 dark:bg-slate-900/60 border border-slate-300 dark:border-slate-700/80 focus:border-pink-500 focus:ring-1 focus:ring-pink-500 text-sm outline-none transition-all dark:text-white"
                            placeholder="{{ __('Enter username, email, or phone number') }}" required>
                    </div>
                    @error('login')
                        @if(!str_contains($message, 'suspended'))
                            <span class="text-xs text-rose-500 mt-1 block font-semibold">{{ $message }}</span>
                        @endif
                    @enderror
                </div>

                <!-- Password Field -->
                <div>
                    <div class="flex justify-between items-center mb-2">
                        <label for="password"
                            class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Password') }}</label>
                        <a href="/forgot-password" wire:navigate
                            class="text-xs text-pink-500 dark:text-pink-400 hover:underline font-bold">{{ __('Forgot Password?') }}</a>
                    </div>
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

                <!-- Remember Me -->
                <div class="flex items-center">
                    <label for="remember" class="flex items-center cursor-pointer select-none group text-xs text-slate-500 dark:text-slate-400 font-semibold">
                        <div class="relative w-5 h-5 mr-2.5 flex items-center justify-center">
                            <input type="checkbox" id="remember" wire:model="remember" class="sr-only peer">
                            <!-- Checkbox background & border -->
                            <div class="absolute inset-0 rounded-md border-2 border-slate-300 dark:border-slate-700 bg-white/40 dark:bg-slate-900/40 transition-all duration-300 peer-checked:border-pink-500 peer-checked:bg-gradient-to-r peer-checked:from-pink-500 peer-checked:to-rose-500 shadow-sm group-hover:border-pink-400 dark:group-hover:border-pink-400"></div>
                            <!-- Checkmark Icon -->
                            <svg class="absolute w-3.5 h-3.5 text-white opacity-0 scale-50 transition-all duration-300 peer-checked:opacity-100 peer-checked:scale-100 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        {{ __('Remember Me') }}
                    </label>
                </div>

                <!-- Turnstile Widget -->
                <div class="flex flex-col items-center justify-center py-2">
                    <div wire:ignore
                        x-data="{
                            widgetId: null,
                            currentTheme: document.documentElement.classList.contains('dark') ? 'dark' : 'light',
                            init() {
                                this.render();
                                $wire.on('reset-turnstile', () => {
                                    if (window.turnstile && this.widgetId !== null) {
                                        try {
                                            window.turnstile.reset(this.widgetId);
                                        } catch (e) {}
                                    }
                                });

                                const observer = new MutationObserver(() => {
                                    const newTheme = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
                                    if (newTheme !== this.currentTheme) {
                                        this.currentTheme = newTheme;
                                        this.render();
                                    }
                                });
                                observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

                                this.$cleanup(() => {
                                    observer.disconnect();
                                    if (window.turnstile && this.widgetId !== null) {
                                        try {
                                            window.turnstile.remove(this.widgetId);
                                        } catch (e) {}
                                    }
                                });
                            },
                            render() {
                                if (window.turnstile) {
                                    if (this.widgetId !== null) {
                                        try {
                                            window.turnstile.remove(this.widgetId);
                                        } catch (e) {}
                                        this.widgetId = null;
                                    }
                                    this.widgetId = window.turnstile.render(this.$refs.turnstileEl, {
                                        sitekey: '{{ config('services.turnstile.site_key') }}',
                                        theme: this.currentTheme,
                                        callback: (token) => {
                                            $wire.set('turnstileResponse', token, false);
                                        },
                                        'expired-callback': () => {
                                            $wire.set('turnstileResponse', '', false);
                                        },
                                        'error-callback': () => {
                                            $wire.set('turnstileResponse', '', false);
                                        }
                                    });
                                } else {
                                    setTimeout(() => this.render(), 100);
                                }
                            }
                        }"
                        id="turnstile-container">
                        <div x-ref="turnstileEl"></div>
                    </div>
                    @error('turnstileResponse')
                        <span class="text-xs text-rose-500 mt-2 block font-semibold text-center">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Submit Button -->
                <div>
                    <button type="submit" wire:loading.attr="disabled"
                        class="w-full py-3.5 rounded-lg btn-skeuo-primary text-white font-extrabold shadow-lg transition-all duration-300 cursor-pointer disabled:opacity-75 disabled:cursor-not-allowed uppercase tracking-wider text-xs">
                        <span wire:loading.remove wire:target="submit">
                            {{ __('Log In') }} <i class="fas fa-sign-in-alt ml-2"></i>
                        </span>
                        <span wire:loading wire:target="submit" class="flex items-center justify-center gap-2">
                            <i class="fas fa-circle-notch fa-spin"></i> {{ __('Processing...') }}
                        </span>
                    </button>
                </div>
            </form>

            <!-- Bottom Link -->
            <div class="mt-8 text-center border-t border-slate-200/60 dark:border-slate-800 pt-6">
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                    {{ __('Don\'t have an account?') }}
                    <a href="/register" wire:navigate
                        class="text-pink-500 dark:text-pink-400 font-bold hover:underline">{{ __('Register here') }}</a>
                </p>
            </div>
        </div>
    </div>
</div>