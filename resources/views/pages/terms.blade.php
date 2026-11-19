@extends('layouts.app')

@section('content')
<div class="pt-28 pb-24 max-w-3xl mx-auto px-4 sm:px-6">
    <div class="rounded-lg border border-border bg-card p-6 sm:p-10">
        <a href="/" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground hover:text-foreground mb-8 transition-colors">
            <i class="fas fa-arrow-left text-[10px]"></i> {{ __('Back to Home') }}
        </a>

        <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-foreground mb-1">{{ __('Terms of Service') }}</h1>
        <p class="text-xs font-mono text-muted-foreground mb-8">{{ __('Last Updated:') }} 22 August 2025</p>

        <div class="text-sm text-muted-foreground leading-relaxed space-y-6">
            <p>
                {{ __('By using the Ryzumi API ("API"), you agree to comply with the terms and conditions outlined in this document. If you do not agree with these terms, please refrain from using our API service.') }}
            </p>

            <div class="border-t border-border"></div>

            <!-- 01 -->
            <div class="space-y-3 pt-2">
                <h2 class="text-base font-semibold text-foreground flex items-center gap-2.5">
                    <span class="font-mono text-xs text-muted-foreground">01</span>
                    <span>{{ __('Generative AI Usage Policy') }}</span>
                </h2>
                <p>{{ __('All AI endpoints and Generative AI features of Ryzumi Network are subject to the following rules:') }}</p>
                <ul class="list-disc list-inside pl-2 space-y-1">
                    <li>{{ __('No spam, flooding, or abuse of any kind.') }}</li>
                    <li>{{ __('Permitted purposes only: non-commercial use, chatbot interactions, and generating lawful content.') }}</li>
                    <li>{{ __('Strictly prohibited: any NSFW content in any form.') }}</li>
                    <li>{{ __('High request-rate scenarios are not allowed (e.g., chat filtering pipelines, auto-AI loops, etc.).') }}</li>
                </ul>
                <p class="font-medium text-destructive">{{ __('Violations may result in:') }}</p>
                <ul class="list-disc list-inside pl-2 space-y-1">
                    <li>{{ __('Blocking of entire IP ranges') }}</li>
                    <li>{{ __('Direct blocking via ASN') }}</li>
                </ul>

                <div class="mt-4 p-4 rounded-md border border-border bg-muted/40">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-md border border-border bg-background text-foreground flex items-center justify-center shrink-0">
                            <i class="fas fa-robot text-xs"></i>
                        </div>
                        <div class="space-y-1">
                            <h3 class="text-sm font-semibold text-foreground">
                                {{ __('Need AI for Heavy Workloads or Higher Limits?') }}
                            </h3>
                            <p class="text-xs text-muted-foreground leading-relaxed">
                                {{ __('If you need AI for intensive use cases, commercial workloads, or greater flexibility, check out our dedicated platform at') }}
                                <a href="https://ai.ryzumi.net" target="_blank" rel="noopener noreferrer"
                                    class="font-medium text-foreground underline underline-offset-4 hover:opacity-80">ai.ryzumi.net</a>,
                                {{ __('starting from just 4k IDR per 28 days with 5M tokens.') }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 02 -->
            <div class="space-y-2 pt-2">
                <h2 class="text-base font-semibold text-foreground flex items-center gap-2.5">
                    <span class="font-mono text-xs text-muted-foreground">02</span>
                    <span>{{ __('Uploader to Ryzumi CDN') }}</span>
                </h2>
                <p>
                    {{ __('All files uploaded to Ryzumi CDN are publicly accessible via the bucket list at') }}
                    <code class="px-1.5 py-0.5 rounded bg-muted text-foreground font-mono text-xs">r1.ryzumi.net</code>.
                    {{ __('Ryzumi Network is not responsible for any content uploaded. Files are automatically deleted by the system within 24 hours.') }}
                </p>
            </div>

            <!-- 03 -->
            <div class="space-y-2 pt-2">
                <h2 class="text-base font-semibold text-foreground flex items-center gap-2.5">
                    <span class="font-mono text-xs text-muted-foreground">03</span>
                    <span>{{ __('Fair Use') }}</span>
                </h2>
                <p>{{ __('Users may access and use the API as long as usage does not overload or disrupt the service. Ryzumi Network reserves the right to review and modify fair use criteria.') }}</p>
            </div>

            <!-- 04 -->
            <div class="space-y-2 pt-2">
                <h2 class="text-base font-semibold text-foreground flex items-center gap-2.5">
                    <span class="font-mono text-xs text-muted-foreground">04</span>
                    <span>{{ __('Prohibition of Spam and Flooding') }}</span>
                </h2>
                <p>{{ __('Spam or flooding requests, whether manual or automated, are prohibited. Violations may cause temporary or permanent suspension.') }}</p>
            </div>

            <!-- 05 -->
            <div class="space-y-2 pt-2">
                <h2 class="text-base font-semibold text-foreground flex items-center gap-2.5">
                    <span class="font-mono text-xs text-muted-foreground">05</span>
                    <span>{{ __('Restriction on Use of API for Other Services') }}</span>
                </h2>
                <p>{{ __('Users may not use Ryzumi API as a proxy for other services or integrate third-party applications without explicit permission.') }}</p>
            </div>

            <!-- 06 -->
            <div class="space-y-3 pt-2">
                <h2 class="text-base font-semibold text-foreground flex items-center gap-2.5">
                    <span class="font-mono text-xs text-muted-foreground">06</span>
                    <span>{{ __('Prohibition of Commercial Use & Target Audience') }}</span>
                </h2>
                <p>{{ __('This API is strictly intended for individuals who want to learn about REST APIs, conduct staging tests, or build personal hobby projects.') }}</p>
                <p class="font-medium text-destructive">{{ __('Commercial use is strictly prohibited:') }}</p>
                <ul class="list-disc list-inside pl-2 space-y-1">
                    <li>{{ __('You may not use this API for commercial applications, enterprise environments, or business-critical logic.') }}</li>
                    <li>{{ __('You may not monetize, resell, wrap, or redistribute our API endpoints for financial gain.') }}</li>
                    <li>{{ __('If we detect commercial traffic patterns or high load indicating commercial operations, your API access will be terminated immediately.') }}</li>
                </ul>
            </div>

            <!-- 07 -->
            <div class="space-y-2 pt-2">
                <h2 class="text-base font-semibold text-foreground flex items-center gap-2.5">
                    <span class="font-mono text-xs text-muted-foreground">07</span>
                    <span>{{ __('Access Rights and Restrictions') }}</span>
                </h2>
                <p>{{ __('Ryzumi Network may suspend or terminate access if usage violates these terms or threatens system performance/security.') }}</p>
            </div>

            <!-- 08 -->
            <div class="space-y-2 pt-2">
                <h2 class="text-base font-semibold text-foreground flex items-center gap-2.5">
                    <span class="font-mono text-xs text-muted-foreground">08</span>
                    <span>{{ __('Abuse and Responsibility') }}</span>
                </h2>
                <p>{{ __('Users are fully responsible for their API usage and must ensure compliance with laws. Abuse or misuse should be reported immediately to Ryzumi Network.') }}</p>
            </div>

            <!-- 09 -->
            <div class="space-y-2 pt-2">
                <h2 class="text-base font-semibold text-foreground flex items-center gap-2.5">
                    <span class="font-mono text-xs text-muted-foreground">09</span>
                    <span>{{ __('Changes to Terms and Conditions') }}</span>
                </h2>
                <p>{{ __('Ryzumi Network may change, update, or remove these terms at any time without notice. Users should review regularly to stay informed.') }}</p>
            </div>

            <!-- 10 -->
            <div class="space-y-2 pt-2">
                <h2 class="text-base font-semibold text-foreground flex items-center gap-2.5">
                    <span class="font-mono text-xs text-muted-foreground">10</span>
                    <span>{{ __('No Stability or SLA Guarantee (Use Official APIs)') }}</span>
                </h2>
                <p>{{ __('This platform relies on non-official, third-party, and reverse-engineered API integrations. As a result, we provide NO SLA, NO GUARANTEE OF UPTIME, AND NO ACCURACY WARRANTY.') }}</p>
                <p>{{ __('If you are looking for stability, reliability, high uptime, and a production-ready environment for your app or service, you must use the official APIs of the respective service providers. Any reliance on our API for production or commercial purposes is done at your own sole risk.') }}</p>
            </div>
        </div>
    </div>
</div>
@endsection
