<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

new class extends Component
{
    public $username = '';
    public $email = '';
    public $phone = '';
    public $password = '';
    public $password_confirmation = '';
    public $turnstileResponse = '';

    public bool $isGoogleRegister = false;
    public string $googleName = '';

    public function mount(): void
    {
        $googleData = session('google_register');
        if (is_array($googleData) && !empty($googleData['google_id']) && !empty($googleData['email'])) {
            $this->isGoogleRegister = true;
            $this->email = (string) $googleData['email'];
            $this->googleName = (string) ($googleData['name'] ?? '');
        }
    }

    public function cancelGoogleRegister(): void
    {
        session()->forget('google_register');
        $this->isGoogleRegister = false;
        $this->email = '';
        $this->googleName = '';
        $this->resetValidation();
    }

    protected function rules(): array
    {
        return [
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9._-]+$/', 'unique:users,username'],
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => ['required', 'string', 'regex:/^08\d{7,}$/', 'unique:users,phone'],
            'password' => $this->isGoogleRegister
                ? 'nullable|string|min:6|confirmed'
                : 'required|string|min:6|confirmed',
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
        $googleData = null;

        if ($this->isGoogleRegister) {
            $googleData = session('google_register');
            if (!is_array($googleData) || empty($googleData['google_id']) || empty($googleData['email'])) {
                $this->isGoogleRegister = false;
                $this->email = '';
                $this->addError('email', __('Google registration session expired. Please try again.'));
                $this->turnstileResponse = '';
                $this->dispatch('reset-turnstile');
                return;
            }

            // Always enforce the verified Google email from server session
            $this->email = strtolower(trim((string) $googleData['email']));

            if (User::where('google_id', $googleData['google_id'])->exists()) {
                session()->forget('google_register');
                $this->isGoogleRegister = false;
                $this->addError('email', __('This Google account is already registered. Please log in instead.'));
                $this->turnstileResponse = '';
                $this->dispatch('reset-turnstile');
                return;
            }
        }

        try {
            $this->validate();
        } catch (ValidationException $e) {
            $this->turnstileResponse = '';
            $this->dispatch('reset-turnstile');
            throw $e;
        }

        $user = User::create([
            'username' => strtolower($this->username),
            'email' => strtolower(trim($this->email)),
            'google_id' => $this->isGoogleRegister ? (string) $googleData['google_id'] : null,
            'google_email' => $this->isGoogleRegister ? strtolower(trim((string) $googleData['email'])) : null,
            'phone' => $this->phone,
            'password' => !empty($this->password) ? Hash::make($this->password) : null,
            'role' => 2, // default is 2 (user)
            'plan_id' => null, // No default plan assigned before email verification
        ]);

        if ($this->isGoogleRegister) {
            session()->forget('google_register');
        }

        event(new Registered($user));

        Auth::login($user);

        return $this->redirect(route('dashboard'), navigate: true);
    }
};
?>

<div class="min-h-[100dvh] flex flex-col items-center justify-center pt-24 pb-16 px-4">
    <div class="w-full max-w-md mx-auto">
        <!-- Back to Home -->
        <div class="mb-6">
            <a href="/" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground hover:text-foreground transition-colors">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>{{ __('Back to Landing Page') }}</span>
            </a>
        </div>

        @if (session()->has('google_error'))
            <div class="mb-4 p-3.5 rounded-md border border-destructive/40 bg-destructive/10 text-destructive text-xs flex gap-3 items-start">
                <i class="fas fa-circle-exclamation mt-0.5 shrink-0"></i>
                <p class="leading-relaxed">{{ session('google_error') }}</p>
            </div>
        @endif

        @if (session()->has('google_info'))
            <div class="mb-4 p-3.5 rounded-md border border-sky-500/30 bg-sky-500/10 text-sky-700 dark:text-sky-400 text-xs flex gap-3 items-start">
                <i class="fas fa-circle-info mt-0.5 shrink-0"></i>
                <p class="leading-relaxed">{{ session('google_info') }}</p>
            </div>
        @endif

        <!-- Shadcn Auth Card -->
        <div class="rounded-lg border border-border bg-card text-card-foreground shadow-xs p-6 sm:p-8">
            <div class="space-y-1.5 mb-6">
                <h2 class="text-2xl font-semibold tracking-tight text-foreground">{{ __('Join Us!') }}</h2>
                <p class="text-sm text-muted-foreground">
                    @if ($isGoogleRegister)
                        {{ __('Complete your registration using your Google account') }}
                    @else
                        {{ __('Create your Ryzumi developer account') }}
                    @endif
                </p>
            </div>

            @if (!$isGoogleRegister)
                <!-- Google Register Button -->
                <a href="{{ route('auth.google.redirect', ['intent' => 'register']) }}"
                    class="w-full h-10 px-4 rounded-md border border-border bg-background hover:bg-accent text-foreground font-medium text-sm transition-colors inline-flex items-center justify-center gap-2.5">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                        <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24z"/>
                        <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14z"/>
                        <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96z"/>
                    </svg>
                    <span>{{ __('Register with Google') }}</span>
                </a>

                <!-- Divider -->
                <div class="relative my-5">
                    <div class="absolute inset-0 flex items-center">
                        <span class="w-full border-t border-border"></span>
                    </div>
                    <div class="relative flex justify-center text-xs uppercase">
                        <span class="bg-card px-2.5 text-muted-foreground">{{ __('Or register with email') }}</span>
                    </div>
                </div>
            @else
                <!-- Connected Google Account Banner -->
                <div class="mb-5 p-3.5 rounded-md border border-border bg-muted/50 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24z"/>
                            <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14z"/>
                            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96z"/>
                        </svg>
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-foreground truncate">{{ __('Registering with Google') }}</p>
                            <p class="text-[11px] text-muted-foreground truncate">{{ $email }}</p>
                        </div>
                    </div>
                    <button type="button" wire:click="cancelGoogleRegister"
                        class="text-xs font-medium text-muted-foreground hover:text-foreground underline underline-offset-4 shrink-0 cursor-pointer">
                        {{ __('Cancel') }}
                    </button>
                </div>
            @endif

            <form wire:submit="submit" class="space-y-4">
                <!-- Username -->
                <div class="space-y-1.5">
                    <label for="username" class="block text-sm font-medium text-foreground">{{ __('Username') }}</label>
                    <input type="text" id="username" wire:model="username"
                        class="ui-input"
                        placeholder="{{ __('Enter username') }}" required>
                    @error('username')
                        <p class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Email -->
                <div class="space-y-1.5">
                    <label for="email" class="block text-sm font-medium text-foreground">{{ __('Email Address') }}</label>
                    @if ($isGoogleRegister)
                        <input type="email" id="email" value="{{ $email }}"
                            class="ui-input bg-muted text-muted-foreground cursor-not-allowed opacity-80"
                            disabled readonly>
                        <p class="text-[11px] text-muted-foreground">
                            {{ __('Email is filled from your Google account and still requires email verification.') }}
                        </p>
                    @else
                        <input type="email" id="email" wire:model="email"
                            class="ui-input"
                            placeholder="{{ __('Enter email address') }}" required>
                    @endif
                    @error('email')
                        <p class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Phone -->
                <div class="space-y-1.5">
                    <label for="phone" class="block text-sm font-medium text-foreground">{{ __('WhatsApp Phone Number') }}</label>
                    <input type="text" id="phone" wire:model="phone"
                        class="ui-input font-mono"
                        placeholder="e.g. 08123456789" required>
                    @error('phone')
                        <p class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Password -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="password" class="block text-sm font-medium text-foreground">{{ __('Password') }}</label>
                        @if ($isGoogleRegister)
                            <span class="text-[11px] text-muted-foreground">{{ __('Optional') }}</span>
                        @endif
                    </div>
                    <div x-data="{ show: false }" class="relative">
                        <input :type="show ? 'text' : 'password'" id="password" wire:model="password"
                            class="ui-input pr-10"
                            placeholder="••••••••" @if (!$isGoogleRegister) required @endif>
                        <button type="button" @click="show = !show"
                            class="btn-pass-toggle absolute inset-y-0 right-0 pr-3 flex items-center text-muted-foreground hover:text-foreground cursor-pointer">
                            <i class="fas text-xs" :class="show ? 'fa-eye-slash' : 'fa-eye'"></i>
                        </button>
                    </div>
                    @if ($isGoogleRegister)
                        <p class="text-[11px] text-muted-foreground">
                            {{ __('You can leave this blank and set a password later in Profile.') }}
                        </p>
                    @endif
                    @error('password')
                        <p class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Confirm Password -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="password_confirmation" class="block text-sm font-medium text-foreground">{{ __('Confirm Password') }}</label>
                        @if ($isGoogleRegister)
                            <span class="text-[11px] text-muted-foreground">{{ __('Optional') }}</span>
                        @endif
                    </div>
                    <div x-data="{ show: false }" class="relative">
                        <input :type="show ? 'text' : 'password'" id="password_confirmation" wire:model="password_confirmation"
                            class="ui-input pr-10"
                            placeholder="••••••••" @if (!$isGoogleRegister) required @endif>
                        <button type="button" @click="show = !show"
                            class="btn-pass-toggle absolute inset-y-0 right-0 pr-3 flex items-center text-muted-foreground hover:text-foreground cursor-pointer">
                            <i class="fas text-xs" :class="show ? 'fa-eye-slash' : 'fa-eye'"></i>
                        </button>
                    </div>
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
                        {{ __('Register Account') }}
                    </span>
                    <span wire:loading wire:target="submit" class="inline-flex items-center gap-2">
                        <i class="fas fa-circle-notch fa-spin text-xs"></i> {{ __('Processing...') }}
                    </span>
                </button>
            </form>

            <div class="mt-6 text-center border-t border-border pt-5">
                <p class="text-sm text-muted-foreground">
                    {{ __('Already have an account?') }}
                    <a href="/login" wire:navigate class="text-foreground font-medium underline underline-offset-4 hover:opacity-80">{{ __('Log in here') }}</a>
                </p>
            </div>
        </div>
    </div>
</div>
