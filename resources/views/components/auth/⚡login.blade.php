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

<div class="min-h-[100dvh] flex flex-col items-center justify-center pt-24 pb-16 px-4">
    <div class="w-full max-w-md mx-auto">
        <!-- Back to Home -->
        <div class="mb-6">
            <a href="/" wire:navigate
                class="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground hover:text-foreground transition-colors">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>{{ __('Back to Landing Page') }}</span>
            </a>
        </div>

        <!-- Suspended Warning Alert -->
        @error('login')
            @if(str_contains($message, 'suspended'))
                <div class="mb-4 p-3.5 rounded-md border border-destructive/40 bg-destructive/10 text-destructive text-xs flex gap-3 items-start">
                    <i class="fas fa-circle-exclamation mt-0.5 shrink-0"></i>
                    <div class="space-y-0.5">
                        <p class="font-semibold">{{ __('Access Restricted') }}</p>
                        <p class="leading-relaxed opacity-90">{{ $message }}</p>
                    </div>
                </div>
            @endif
        @enderror

        <!-- Shadcn Auth Card -->
        <div class="rounded-lg border border-border bg-card text-card-foreground shadow-xs p-6 sm:p-8">
            <div class="space-y-1.5 mb-6">
                <h2 class="text-2xl font-semibold tracking-tight text-foreground">{{ __('Welcome Back!') }}</h2>
                <p class="text-sm text-muted-foreground">{{ __('Log in to access your developer dashboard') }}</p>
            </div>

            <form wire:submit="submit" class="space-y-4">
                <!-- Username / Email / Phone Field -->
                <div class="space-y-1.5">
                    <label for="login" class="block text-sm font-medium text-foreground">
                        {{ __('Username, Email, or Phone Number') }}
                    </label>
                    <input type="text" id="login" wire:model="login"
                        class="ui-input"
                        placeholder="{{ __('Enter username, email, or phone number') }}" required>
                    @error('login')
                        @if(!str_contains($message, 'suspended'))
                            <p class="text-xs text-destructive">{{ $message }}</p>
                        @endif
                    @enderror
                </div>

                <!-- Password Field -->
                <div class="space-y-1.5">
                    <div class="flex justify-between items-center">
                        <label for="password" class="block text-sm font-medium text-foreground">
                            {{ __('Password') }}
                        </label>
                        <a href="/forgot-password" wire:navigate
                            class="text-xs font-medium text-muted-foreground hover:text-foreground underline-offset-4 hover:underline">
                            {{ __('Forgot Password?') }}
                        </a>
                    </div>
                    <div x-data="{ show: false }" class="relative">
                        <input :type="show ? 'text' : 'password'" id="password" wire:model="password"
                            class="ui-input pr-10"
                            placeholder="••••••••" required>
                        <button type="button" @click="show = !show"
                            class="btn-pass-toggle absolute inset-y-0 right-0 pr-3 flex items-center text-muted-foreground hover:text-foreground cursor-pointer">
                            <i class="fas text-xs" :class="show ? 'fa-eye-slash' : 'fa-eye'"></i>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Remember Me -->
                <div class="flex items-center pt-1">
                    <label for="remember" class="flex items-center gap-2 cursor-pointer select-none text-sm text-muted-foreground hover:text-foreground">
                        <input type="checkbox" id="remember" wire:model="remember"
                            class="h-4 w-4 rounded border-input accent-zinc-900 dark:accent-zinc-100 cursor-pointer">
                        <span>{{ __('Remember Me') }}</span>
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
                        <p class="text-xs text-destructive mt-2 text-center">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Submit Button -->
                <button type="submit" wire:loading.attr="disabled"
                    class="w-full h-10 px-4 rounded-md bg-primary text-primary-foreground hover:opacity-90 font-medium text-sm transition-opacity cursor-pointer disabled:opacity-50 inline-flex items-center justify-center gap-2">
                    <span wire:loading.remove wire:target="submit">
                        {{ __('Log In') }}
                    </span>
                    <span wire:loading wire:target="submit" class="inline-flex items-center gap-2">
                        <i class="fas fa-circle-notch fa-spin text-xs"></i> {{ __('Processing...') }}
                    </span>
                </button>
            </form>

            <!-- Bottom Link -->
            <div class="mt-6 text-center border-t border-border pt-5">
                <p class="text-sm text-muted-foreground">
                    {{ __('Don\'t have an account?') }}
                    <a href="/register" wire:navigate
                        class="text-foreground font-medium underline underline-offset-4 hover:opacity-80">{{ __('Register here') }}</a>
                </p>
            </div>
        </div>
    </div>
</div>