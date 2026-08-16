@extends('layouts.app')

@section('content')
    <div class="py-24 max-w-4xl mx-auto px-4 sm:px-6">
        <div
            class="bg-white/80 dark:bg-slate-800/80 backdrop-blur-md rounded-[2.5rem] p-8 md:p-12 shadow-xl border border-pink-100/50 dark:border-slate-700/50">
            <!-- Back Link -->
            <a href="/"
                class="inline-flex items-center gap-2 text-xs font-bold text-pink-600 dark:text-pink-400 hover:text-pink-700 dark:hover:text-pink-300 mb-8 transition-colors">
                <i class="fas fa-arrow-left"></i> {{ __('Back to Home') }}
            </a>

            <!-- Title -->
            <h1 class="text-3xl md:text-4xl font-extrabold text-slate-800 dark:text-white font-cute mb-2">
                {{ __('Terms of Service') }}</h1>
            <p class="text-xs text-slate-400 mb-8">{{ __('Last Updated:') }} 22 August 2025</p>

            <!-- Content -->
            <div
                class="prose dark:prose-invert max-w-none text-slate-600 dark:text-slate-300 text-sm leading-relaxed space-y-6">
                <p>
                    {{ __('By using the Ryzumi API ("API"), you agree to comply with the terms and conditions outlined in this document. If you do not agree with these terms, please refrain from using our API service.') }}
                </p>

                <hr class="border-slate-100 dark:border-slate-700/50 my-6">

                <div class="space-y-4">
                    <h2 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2 font-cute">
                        <span
                            class="flex items-center justify-center w-6 h-6 rounded-lg bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 text-xs font-bold">1</span>
                        {{ __('Generative AI Usage Policy') }}
                    </h2>
                    <p>
                        {{ __('All AI endpoints and Generative AI features of Ryzumi Network are subject to the following rules:') }}
                    </p>
                    <ul class="list-disc list-inside pl-4 space-y-1.5">
                        <li>{{ __('No spam, flooding, or abuse of any kind.') }}</li>
                        <li>{{ __('Permitted purposes only: non-commercial use, chatbot interactions, and generating lawful content.') }}
                        </li>
                        <li>{{ __('Strictly prohibited: any NSFW content in any form.') }}</li>
                        <li>{{ __('High request-rate scenarios are not allowed (e.g., chat filtering pipelines, auto-AI loops, etc.).') }}
                        </li>
                    </ul>
                    <p class="font-semibold text-rose-500 dark:text-rose-400">
                        {{ __('Violations may result in:') }}
                    </p>
                    <ul class="list-disc list-inside pl-4 space-y-1.5">
                        <li>{{ __('Blocking of entire IP ranges') }}</li>
                        <li>{{ __('Direct blocking via ASN') }}</li>
                    </ul>

                    <div
                        class="mt-4 p-4 rounded-2xl bg-pink-50/70 dark:bg-pink-950/20 border border-pink-200/60 dark:border-pink-800/40 text-slate-700 dark:text-slate-200">
                        <div class="flex items-start gap-3">
                            <div
                                class="flex-shrink-0 w-8 h-8 rounded-xl bg-pink-100 dark:bg-pink-900/40 text-pink-500 flex items-center justify-center text-sm shadow-sm">
                                <i class="fas fa-sparkles"></i>
                            </div>
                            <div class="space-y-1">
                                <h3 class="text-sm font-bold text-slate-800 dark:text-white">
                                    {{ __('Need AI for Heavy Workloads or Higher Limits?') }}
                                </h3>
                                <p class="text-xs md:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                                    {{ __('If you need AI for intensive use cases, commercial workloads, or greater flexibility, check out our dedicated platform at') }}
                                    <a href="https://ai.ryzumi.net" target="_blank" rel="noopener noreferrer"
                                        class="font-bold text-pink-600 dark:text-pink-400 hover:text-pink-700 dark:hover:text-pink-300 underline decoration-pink-300 dark:decoration-pink-600 underline-offset-2">ai.ryzumi.net</a>,
                                    {{ __('starting from just 6k IDR per 28 days with 5M tokens.') }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="space-y-4 pt-4">
                    <h2 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2 font-cute">
                        <span
                            class="flex items-center justify-center w-6 h-6 rounded-lg bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 text-xs font-bold">2</span>
                        {{ __('Uploader to Ryzumi CDN') }}
                    </h2>
                    <p>
                        {{ __('All files uploaded to Ryzumi CDN are publicly accessible via the bucket list at') }} <code
                            class="bg-slate-100 dark:bg-slate-900 px-1.5 py-0.5 rounded text-pink-500">r1.ryzumi.net</code>.
                        {{ __('Ryzumi Network is not responsible for any content uploaded. Files are automatically deleted by the system within 24 hours.') }}
                    </p>
                </div>

                <div class="space-y-4 pt-4">
                    <h2 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2 font-cute">
                        <span
                            class="flex items-center justify-center w-6 h-6 rounded-lg bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 text-xs font-bold">3</span>
                        {{ __('Fair Use') }}
                    </h2>
                    <p>
                        {{ __('Users may access and use the API as long as usage does not overload or disrupt the service. Ryzumi Network reserves the right to review and modify fair use criteria.') }}
                    </p>
                </div>

                <div class="space-y-4 pt-4">
                    <h2 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2 font-cute">
                        <span
                            class="flex items-center justify-center w-6 h-6 rounded-lg bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 text-xs font-bold">4</span>
                        {{ __('Prohibition of Spam and Flooding') }}
                    </h2>
                    <p>
                        {{ __('Spam or flooding requests, whether manual or automated, are prohibited. Violations may cause temporary or permanent suspension.') }}
                    </p>
                </div>

                <div class="space-y-4 pt-4">
                    <h2 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2 font-cute">
                        <span
                            class="flex items-center justify-center w-6 h-6 rounded-lg bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 text-xs font-bold">5</span>
                        {{ __('Restriction on Use of API for Other Services') }}
                    </h2>
                    <p>
                        {{ __('Users may not use Ryzumi API as a proxy for other services or integrate third-party applications without explicit permission.') }}
                    </p>
                </div>

                <div class="space-y-4 pt-4">
                    <h2 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2 font-cute">
                        <span
                            class="flex items-center justify-center w-6 h-6 rounded-lg bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 text-xs font-bold">6</span>
                        {{ __('Prohibition of Commercial Use & Target Audience') }}
                    </h2>
                    <p>
                        {{ __('This API is strictly intended for individuals who want to learn about REST APIs, conduct staging tests, or build personal hobby projects.') }}
                    </p>
                    <p class="font-semibold text-rose-500 dark:text-rose-400">
                        {{ __('Commercial use is strictly prohibited:') }}
                    </p>
                    <ul class="list-disc list-inside pl-4 space-y-1.5">
                        <li>{{ __('You may not use this API for commercial applications, enterprise environments, or business-critical logic.') }}
                        </li>
                        <li>{{ __('You may not monetize, resell, wrap, or redistribute our API endpoints for financial gain.') }}
                        </li>
                        <li>{{ __('If we detect commercial traffic patterns or high load indicating commercial operations, your API access will be terminated immediately.') }}
                        </li>
                    </ul>
                </div>

                <div class="space-y-4 pt-4">
                    <h2 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2 font-cute">
                        <span
                            class="flex items-center justify-center w-6 h-6 rounded-lg bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 text-xs font-bold">7</span>
                        {{ __('Access Rights and Restrictions') }}
                    </h2>
                    <p>
                        {{ __('Ryzumi Network may suspend or terminate access if usage violates these terms or threatens system performance/security.') }}
                    </p>
                </div>

                <div class="space-y-4 pt-4">
                    <h2 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2 font-cute">
                        <span
                            class="flex items-center justify-center w-6 h-6 rounded-lg bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 text-xs font-bold">8</span>
                        {{ __('Abuse and Responsibility') }}
                    </h2>
                    <p>
                        {{ __('Users are fully responsible for their API usage and must ensure compliance with laws. Abuse or misuse should be reported immediately to Ryzumi Network.') }}
                    </p>
                </div>

                <div class="space-y-4 pt-4">
                    <h2 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2 font-cute">
                        <span
                            class="flex items-center justify-center w-6 h-6 rounded-lg bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 text-xs font-bold">9</span>
                        {{ __('Changes to Terms and Conditions') }}
                    </h2>
                    <p>
                        {{ __('Ryzumi Network may change, update, or remove these terms at any time without notice. Users should review regularly to stay informed.') }}
                    </p>
                </div>

                <div class="space-y-4 pt-4">
                    <h2 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2 font-cute">
                        <span
                            class="flex items-center justify-center w-6 h-6 rounded-lg bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 text-xs font-bold">10</span>
                        {{ __('No Stability or SLA Guarantee (Use Official APIs)') }}
                    </h2>
                    <p>
                        {{ __('This platform relies on non-official, third-party, and reverse-engineered API integrations. As a result, we provide NO SLA, NO GUARANTEE OF UPTIME, AND NO ACCURACY WARRANTY.') }}
                    </p>
                    <p>
                        {{ __('If you are looking for stability, reliability, high uptime, and a production-ready environment for your app or service, you must use the official APIs of the respective service providers. Any reliance on our API for production or commercial purposes is done at your own sole risk.') }}
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection