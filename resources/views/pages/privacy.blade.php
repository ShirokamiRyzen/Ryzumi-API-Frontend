@extends('layouts.app')

@section('content')
<div class="py-24 max-w-4xl mx-auto px-4 sm:px-6">
    <div class="bg-white/80 dark:bg-slate-800/80 backdrop-blur-md rounded-[2.5rem] p-8 md:p-12 shadow-xl border border-pink-100/50 dark:border-slate-700/50">
        <!-- Back Link -->
        <a href="/" class="inline-flex items-center gap-2 text-xs font-bold text-pink-600 dark:text-pink-400 hover:text-pink-700 dark:hover:text-pink-300 mb-8 transition-colors">
            <i class="fas fa-arrow-left"></i> {{ __('Back to Home') }}
        </a>

        <!-- Title -->
        <h1 class="text-3xl md:text-4xl font-extrabold text-slate-800 dark:text-white font-cute mb-2">{{ __('Privacy Policy') }}</h1>
        <p class="text-xs text-slate-400 mb-8">{{ __('Last Updated:') }} 22 December 2024</p>

        <!-- Content -->
        <div class="prose dark:prose-invert max-w-none text-slate-600 dark:text-slate-300 text-sm leading-relaxed space-y-6">
            <p>
                {{ __('This Privacy Policy outlines how we collect, use, and protect your information when you use the Ryzumi API ("API"). By using the API, you consent to the practices described in this Privacy Policy. If you do not agree with these terms, please refrain from using our API service.') }}
            </p>

            <hr class="border-slate-100 dark:border-slate-700/50 my-6">

            <div class="space-y-4">
                <h2 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2 font-cute">
                    <span class="flex items-center justify-center w-6 h-6 rounded-lg bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 text-xs font-bold">1</span>
                    {{ __('Information Collection') }}
                </h2>
                <p>
                    {{ __('We may collect personal information when you interact with the Ryzumi API, including but not limited to IP addresses, usage data, and request logs. This information helps us improve the performance and security of the API.') }}
                </p>
            </div>

            <div class="space-y-4 pt-4">
                <h2 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2 font-cute">
                    <span class="flex items-center justify-center w-6 h-6 rounded-lg bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 text-xs font-bold">2</span>
                    {{ __('Use of Information') }}
                </h2>
                <p>
                    {{ __('The information we collect may be used to improve the functionality of the API, monitor its performance, and ensure compliance with the terms of use. We do not sell, rent, or share your personal information with third parties without your explicit consent, except as necessary to provide the services.') }}
                </p>
            </div>

            <div class="space-y-4 pt-4">
                <h2 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2 font-cute">
                    <span class="flex items-center justify-center w-6 h-6 rounded-lg bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 text-xs font-bold">3</span>
                    {{ __('Data Security') }}
                </h2>
                <p>
                    {{ __('We take reasonable measures to protect the security of your personal information, including the use of encryption and other safeguards. However, no method of transmission over the Internet is completely secure, and we cannot guarantee the absolute security of your information.') }}
                </p>
            </div>

            <div class="space-y-4 pt-4">
                <h2 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2 font-cute">
                    <span class="flex items-center justify-center w-6 h-6 rounded-lg bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 text-xs font-bold">4</span>
                    {{ __('Cookies and Tracking') }}
                </h2>
                <p>
                    {{ __('Our API may use cookies or other tracking technologies to enhance user experience. These technologies help us analyze how users interact with the API and improve our service. You may choose to disable cookies through your browser settings, but this may affect your experience with the API.') }}
                </p>
            </div>

            <div class="space-y-4 pt-4">
                <h2 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2 font-cute">
                    <span class="flex items-center justify-center w-6 h-6 rounded-lg bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 text-xs font-bold">5</span>
                    {{ __('Third-Party Services') }}
                </h2>
                <p>
                    {{ __('The Ryzumi API may contain links to third-party services. We are not responsible for the privacy practices of these services. We encourage users to review the privacy policies of any third-party services before providing any personal information.') }}
                </p>
            </div>

            <div class="space-y-4 pt-4">
                <h2 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2 font-cute">
                    <span class="flex items-center justify-center w-6 h-6 rounded-lg bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 text-xs font-bold">6</span>
                    {{ __('User Rights') }}
                </h2>
                <p>
                    {{ __('You have the right to access, correct, or delete your personal information. If you wish to exercise these rights, please contact us through the provided communication channels.') }}
                </p>
            </div>

            <div class="space-y-4 pt-4">
                <h2 class="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2 font-cute">
                    <span class="flex items-center justify-center w-6 h-6 rounded-lg bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 text-xs font-bold">7</span>
                    {{ __('Changes to Privacy Policy') }}
                </h2>
                <p>
                    {{ __('We reserve the right to update or modify this Privacy Policy at any time. Changes to this policy will be reflected on this page with the updated date. We encourage you to periodically review this policy to stay informed about how we protect your information.') }}
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
