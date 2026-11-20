@auth
@php
    $isAdmin = (int) auth()->user()->role === 1;
    $quickPrompts = $isAdmin
        ? [
            __('Summarize current system status & statistics'),
            __('List active subscription plans and limits'),
            __('Explain IP cooldown and ASN blocking rules'),
        ]
        : [
            __('Check my current plan, limits & whitelisted IPs'),
            __('How do I whitelist my IP and avoid 403 errors?'),
            __('What API categories are available right now?'),
        ];

    $aiI18n = [
        'thinking' => __('Thinking...'),
        'copied' => __('Copied!'),
        'requestFailed' => __('Failed to get a response from AI.'),
        'networkError' => __('Network error. Please check your connection and try again.'),
        'clearConfirmTitle' => __('Clear chat history?'),
        'clearConfirmText' => __('All saved messages and images in this browser will be removed.'),
        'clearConfirmYes' => __('Clear'),
        'cancel' => __('Cancel'),
        'invalidImageTitle' => __('Unsupported file'),
        'invalidImageText' => __('Please choose a valid image file.'),
        'compressErrorTitle' => __('Image error'),
        'compressErrorText' => __('Failed to compress the selected image.'),
        'storageTrimTitle' => __('Storage optimized'),
        'storageTrimText' => __('Older chat media was trimmed to fit browser storage.'),
    ];
@endphp

<div id="ai-chat-widget"
     data-endpoint="{{ route('dashboard.ai-chat.send') }}"
     data-user-id="{{ auth()->id() }}"
     data-csrf="{{ csrf_token() }}"
     data-i18n='@json($aiI18n)'
     class="fixed bottom-5 right-5 z-50 flex flex-col items-end">

    <!-- Chat Panel -->
    <div data-ai-panel
         class="hidden flex-col w-[calc(100vw-2rem)] sm:w-[400px] h-[min(560px,calc(100dvh-6.5rem))] mb-3 rounded-lg border border-border bg-card text-card-foreground shadow-lg overflow-hidden relative">

        <!-- Drag & Drop Image Overlay -->
        <div data-ai-drop-overlay
             class="hidden absolute inset-0 z-20 bg-background/90 border-2 border-dashed border-primary rounded-lg flex-col items-center justify-center gap-2 pointer-events-none">
            <div class="w-10 h-10 rounded-md bg-primary/10 text-primary flex items-center justify-center">
                <i class="fas fa-image text-base"></i>
            </div>
            <p class="text-xs font-medium text-foreground">{{ __('Drop image to attach') }}</p>
            <p class="text-[11px] text-muted-foreground font-mono">{{ __('Auto-compressed to 70% JPEG') }}</p>
        </div>

        <!-- Header -->
        <div class="flex items-center justify-between px-3.5 py-2.5 border-b border-border bg-card shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <img src="{{ asset('AI_Avatar.png') }}"
                     alt="Ryzumi Starlette"
                     class="w-8 h-8 rounded-full object-cover border border-border shrink-0 bg-muted">
                <div class="min-w-0">
                    <h3 class="text-sm font-semibold tracking-tight text-foreground truncate leading-tight">
                        Ryzumi Starlette
                    </h3>
                    <p class="text-[11px] text-muted-foreground truncate leading-tight mt-0.5">
                        {{ $isAdmin ? __('Admin & System Context') : __('API & Account Assistant') }}
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-1 shrink-0">
                <button type="button"
                        data-ai-clear
                        title="{{ __('Clear chat history') }}"
                        aria-label="{{ __('Clear chat history') }}"
                        class="w-7 h-7 rounded-md text-muted-foreground hover:text-destructive hover:bg-accent flex items-center justify-center transition-colors cursor-pointer">
                    <i class="fas fa-trash-alt text-xs"></i>
                </button>
                <button type="button"
                        data-ai-close
                        title="{{ __('Close') }}"
                        aria-label="{{ __('Close') }}"
                        class="w-7 h-7 rounded-md text-muted-foreground hover:text-foreground hover:bg-accent flex items-center justify-center transition-colors cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        </div>

        <!-- Messages Scroll Container -->
        <div data-ai-messages
             class="flex-1 overflow-y-auto px-3.5 py-3 space-y-3 bg-background/40 scroll-smooth">

            <!-- Empty State -->
            <div data-ai-empty class="h-full flex flex-col items-center justify-center text-center px-2 py-6">
                <img src="{{ asset('AI_Avatar.png') }}"
                     alt="Ryzumi Starlette"
                     class="w-12 h-12 rounded-full object-cover border border-border mb-3 bg-muted">
                <p class="text-sm font-semibold text-foreground tracking-tight">
                    {{ __('How can I help you today?') }}
                </p>
                <p class="text-xs text-muted-foreground mt-1 max-w-[280px] leading-relaxed">
                    {{ __('Ask about Ryzumi API endpoints, plans, IP whitelist rules, or attach a screenshot for troubleshooting.') }}
                </p>
                <div class="mt-4 w-full space-y-1.5">
                    @foreach ($quickPrompts as $prompt)
                        <button type="button"
                                data-ai-prompt="{{ $prompt }}"
                                class="w-full text-left px-3 py-2 rounded-md border border-border bg-card hover:bg-accent text-xs text-foreground transition-colors flex items-center justify-between gap-2 cursor-pointer">
                            <span class="truncate">{{ $prompt }}</span>
                            <i class="fas fa-arrow-right text-[10px] text-muted-foreground shrink-0"></i>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Pending Image Preview Bar -->
        <div data-ai-preview-wrap
             class="hidden items-center justify-between gap-2.5 px-3.5 py-2 border-t border-border bg-muted/50 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <img data-ai-preview-img
                     src=""
                     alt="{{ __('Image preview') }}"
                     class="w-10 h-10 rounded-md object-cover border border-border bg-background shrink-0">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-foreground truncate">{{ __('Image attached') }}</p>
                    <p data-ai-preview-size class="text-[10px] font-mono text-muted-foreground truncate"></p>
                </div>
            </div>
            <button type="button"
                    data-ai-preview-remove
                    title="{{ __('Remove image') }}"
                    aria-label="{{ __('Remove image') }}"
                    class="w-7 h-7 rounded-md text-muted-foreground hover:text-destructive hover:bg-accent flex items-center justify-center transition-colors shrink-0 cursor-pointer">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>

        <!-- Composer Form -->
        <form data-ai-form class="p-2.5 border-t border-border bg-card shrink-0">
            <input type="file" data-ai-file accept="image/*" class="hidden">
            <div class="flex items-end gap-2">
                <button type="button"
                        data-ai-attach
                        title="{{ __('Attach image (compressed to 70%)') }}"
                        aria-label="{{ __('Attach image') }}"
                        class="h-9 w-9 rounded-md border border-border bg-background hover:bg-accent text-muted-foreground hover:text-foreground flex items-center justify-center transition-colors shrink-0 cursor-pointer">
                    <i class="fas fa-image text-xs"></i>
                </button>
                <textarea data-ai-input
                          rows="1"
                          maxlength="4000"
                          placeholder="{{ __('Ask anything or paste an image...') }}"
                          class="flex-1 resize-none min-h-[36px] max-h-[120px] rounded-md border border-input bg-background px-3 py-2 text-xs text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-1 focus:ring-ring leading-relaxed"></textarea>
                <button type="submit"
                        data-ai-send
                        disabled
                        title="{{ __('Send message') }}"
                        aria-label="{{ __('Send message') }}"
                        class="h-9 w-9 rounded-md bg-primary text-primary-foreground hover:opacity-90 disabled:opacity-40 flex items-center justify-center transition-opacity shrink-0 cursor-pointer">
                    <i class="fas fa-paper-plane text-xs"></i>
                </button>
            </div>
            <div class="mt-2 text-center text-[10px] text-muted-foreground select-none">
                {{ __('Powered with') }}
                <a href="https://ai.ryzumi.net/"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="font-medium text-primary hover:underline underline-offset-2">Ryzumi AI</a>
            </div>
        </form>
    </div>

    <!-- Floating Launcher Button -->
    <button type="button"
            data-ai-toggle
            aria-expanded="false"
            aria-label="{{ __('Open AI Assistant') }}"
            class="h-12 w-12 rounded-full bg-primary text-primary-foreground border border-primary/30 shadow-md hover:opacity-95 flex items-center justify-center transition-all cursor-pointer overflow-hidden p-0">
        <span data-ai-icon-open class="inline-flex items-center justify-center w-full h-full">
            <img src="{{ asset('AI_Avatar.png') }}"
                 alt="Ryzumi Starlette"
                 class="w-full h-full object-cover">
        </span>
        <span data-ai-icon-close class="hidden items-center justify-center w-full h-full">
            <i class="fas fa-times text-base"></i>
        </span>
    </button>
</div>
@endauth
