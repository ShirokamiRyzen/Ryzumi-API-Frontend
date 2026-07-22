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
            $this->dispatch('reset-turnstile');
            throw $e;
        }

        $status = Password::sendResetLink(['email' => $this->email]);

        if ($status === Password::RESET_LINK_SENT) {
            $this->statusMessage = 'Tautan reset password telah dikirim ke email Anda.';
            $this->email = '';
            $this->dispatch('reset-turnstile');
        } else {
            $this->addError('email', 'Gagal mengirim email reset password.');
            $this->dispatch('reset-turnstile');
        }
    }
};
?>

<div class="relative min-h-screen flex items-center justify-center pt-32 pb-12">
    <div class="w-full max-w-md mx-auto px-4">
        <!-- Back to Home -->
        <div class="mb-6 text-center lg:text-left">
            <a href="/" wire:navigate class="text-xs font-bold uppercase tracking-wider text-pink-500 dark:text-pink-400 hover:underline">
                <i class="fas fa-arrow-left mr-1"></i> Back to Landing Page
            </a>
        </div>

        <!-- Glass Card Form -->
        <div class="glass-card-static p-8 md:p-10 rounded-[2.5rem] shadow-2xl relative overflow-hidden">
            <div class="text-center mb-8">
                <h2 class="text-3xl font-extrabold text-violet-700 dark:text-violet-400 font-cute">Reset Password</h2>
                <p class="text-xs text-slate-400 dark:text-slate-500 mt-2">Enter your email to receive a password reset link</p>
            </div>

            <!-- Status Alert -->
            @if ($statusMessage)
                <div class="p-4 mb-6 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900/50 text-emerald-600 dark:text-emerald-300 text-xs font-semibold leading-relaxed">
                    <i class="fas fa-check-circle mr-1"></i> {{ $statusMessage }}
                </div>
            @endif

            <!-- Form -->
            <form wire:submit="submit" class="space-y-6">
                <!-- Email Address -->
                <div>
                    <label for="email" class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Email Address</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <input type="email" id="email" wire:model="email"
                            class="w-full pl-11 pr-4 py-3 rounded-2xl bg-white/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 focus:border-violet-500 focus:ring-1 focus:ring-violet-500 text-sm outline-none transition-all dark:text-white"
                            placeholder="Enter email address" required>
                    </div>
                    @error('email')
                        <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Turnstile Widget -->
                <div class="flex flex-col items-center justify-center py-2" wire:ignore id="turnstile-container">
                    <div id="cf-turnstile-widget"></div>
                    @error('turnstileResponse')
                        <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Submit Button -->
                <div>
                    <button type="submit" wire:loading.attr="disabled"
                        class="w-full py-3.5 rounded-full bg-gradient-to-r from-pink-500 to-rose-500 hover:from-pink-600 hover:to-rose-600 text-white font-bold shadow-lg shadow-pink-500/20 transition-all duration-300 transform hover:-translate-y-0.5 btn-cute cursor-pointer disabled:opacity-75 disabled:cursor-not-allowed">
                        <span wire:loading.remove wire:target="submit">
                            Send Password Reset Link <i class="fas fa-paper-plane ml-2"></i>
                        </span>
                        <span wire:loading wire:target="submit" class="flex items-center justify-center gap-2">
                            <i class="fas fa-circle-notch fa-spin"></i> Processing...
                        </span>
                    </button>
                </div>
            </form>

            <div class="mt-8 text-center border-t border-slate-100 dark:border-slate-800 pt-6">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Remember your password? 
                    <a href="/login" wire:navigate class="text-pink-500 dark:text-pink-400 font-bold hover:underline">Log in here</a>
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