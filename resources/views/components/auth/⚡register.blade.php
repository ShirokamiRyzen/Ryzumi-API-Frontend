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
            $this->turnstileResponse = '';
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

<div class="min-h-[100dvh] flex flex-col items-center justify-center pt-24 pb-16 px-4">
    <div class="w-full max-w-md mx-auto">
        <!-- Back to Home -->
        <div class="mb-6">
            <a href="/" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground hover:text-foreground transition-colors">
                <i class="fas fa-arrow-left text-[10px]"></i>
                <span>{{ __('Back to Landing Page') }}</span>
            </a>
        </div>

        <!-- Shadcn Auth Card -->
        <div class="rounded-lg border border-border bg-card text-card-foreground shadow-xs p-6 sm:p-8">
            <div class="space-y-1.5 mb-6">
                <h2 class="text-2xl font-semibold tracking-tight text-foreground">{{ __('Join Us!') }}</h2>
                <p class="text-sm text-muted-foreground">{{ __('Create your Ryzumi developer account') }}</p>
            </div>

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
                    <input type="email" id="email" wire:model="email"
                        class="ui-input"
                        placeholder="{{ __('Enter email address') }}" required>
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
                    <label for="password" class="block text-sm font-medium text-foreground">{{ __('Password') }}</label>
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

                <!-- Confirm Password -->
                <div class="space-y-1.5">
                    <label for="password_confirmation" class="block text-sm font-medium text-foreground">{{ __('Confirm Password') }}</label>
                    <div x-data="{ show: false }" class="relative">
                        <input :type="show ? 'text' : 'password'" id="password_confirmation" wire:model="password_confirmation"
                            class="ui-input pr-10"
                            placeholder="••••••••" required>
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