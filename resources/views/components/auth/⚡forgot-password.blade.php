<?php

use Livewire\Component;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

new class extends Component
{
    public $email = '';
    public $statusMessage = '';
    public $turnstileResponse = '';

    protected function rules()
    {
        return [
            'email' => 'required|email|exists:users,email',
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

        $status = Password::sendResetLink(['email' => $this->email]);

        if ($status === Password::RESET_LINK_SENT) {
            $this->statusMessage = 'Tautan reset password telah dikirim ke email Anda.';
            $this->email = '';
            $this->turnstileResponse = '';
            $this->dispatch('reset-turnstile');
        } else {
            $this->addError('email', 'Gagal mengirim email reset password.');
            $this->turnstileResponse = '';
            $this->dispatch('reset-turnstile');
        }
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
                <h2 class="text-2xl font-semibold tracking-tight text-foreground">{{ __('Reset Password') }}</h2>
                <p class="text-sm text-muted-foreground">{{ __('Enter your email to receive a password reset link') }}</p>
            </div>

            <!-- Status Alert -->
            @if ($statusMessage)
                <div class="p-3.5 mb-5 rounded-md border border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 text-xs flex items-center gap-2">
                    <i class="fas fa-check-circle shrink-0"></i>
                    <span>{{ __($statusMessage) }}</span>
                </div>
            @endif

            <form wire:submit="submit" class="space-y-4">
                <div class="space-y-1.5">
                    <label for="email" class="block text-sm font-medium text-foreground">{{ __('Email Address') }}</label>
                    <input type="email" id="email" wire:model="email"
                        class="ui-input"
                        placeholder="{{ __('Enter email address') }}" required>
                    @error('email')
                        <p class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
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

                <button type="submit" wire:loading.attr="disabled"
                    class="w-full h-10 px-4 rounded-md bg-primary text-primary-foreground hover:opacity-90 font-medium text-sm transition-opacity cursor-pointer disabled:opacity-50 inline-flex items-center justify-center gap-2">
                    <span wire:loading.remove wire:target="submit">
                        {{ __('Send Reset Link') }}
                    </span>
                    <span wire:loading wire:target="submit" class="inline-flex items-center gap-2">
                        <i class="fas fa-circle-notch fa-spin text-xs"></i> {{ __('Sending...') }}
                    </span>
                </button>
            </form>

            <div class="mt-6 text-center border-t border-border pt-5">
                <p class="text-sm text-muted-foreground">
                    {{ __('Remembered your password?') }}
                    <a href="/login" wire:navigate class="text-foreground font-medium underline underline-offset-4 hover:opacity-80">{{ __('Log in here') }}</a>
                </p>
            </div>
        </div>
    </div>
</div>