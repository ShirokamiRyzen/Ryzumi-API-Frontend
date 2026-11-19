@extends('layouts.app')

@section('content')
<div class="pt-28 pb-24 max-w-3xl mx-auto px-4 sm:px-6">
    <div class="rounded-lg border border-border bg-card p-6 sm:p-10">
        <a href="/" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground hover:text-foreground mb-8 transition-colors">
            <i class="fas fa-arrow-left text-[10px]"></i> {{ __('Back to Home') }}
        </a>

        <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-foreground mb-1">{{ __('Privacy Policy') }}</h1>
        <p class="text-xs font-mono text-muted-foreground mb-8">{{ __('Last Updated:') }} 22 December 2024</p>

        <div class="text-sm text-muted-foreground leading-relaxed space-y-6">
            <p>
                {{ __('This Privacy Policy outlines how we collect, use, and protect your information when you use the Ryzumi API ("API"). By using the API, you consent to the practices described in this Privacy Policy. If you do not agree with these terms, please refrain from using our API service.') }}
            </p>

            <div class="border-t border-border"></div>

            @php
                $sections = [
                    ['num' => '01', 'title' => __('Information Collection'), 'body' => __('We may collect personal information when you interact with the Ryzumi API, including but not limited to IP addresses, usage data, and request logs. This information helps us improve the performance and security of the API.')],
                    ['num' => '02', 'title' => __('Use of Information'), 'body' => __('The information we collect may be used to improve the functionality of the API, monitor its performance, and ensure compliance with the terms of use. We do not sell, rent, or share your personal information with third parties without your explicit consent, except as necessary to provide the services.')],
                    ['num' => '03', 'title' => __('Data Security'), 'body' => __('We take reasonable measures to protect the security of your personal information, including the use of encryption and other safeguards. However, no method of transmission over the Internet is completely secure, and we cannot guarantee the absolute security of your information.')],
                    ['num' => '04', 'title' => __('Cookies and Tracking'), 'body' => __('Our API may use cookies or other tracking technologies to enhance user experience. These technologies help us analyze how users interact with the API and improve our service. You may choose to disable cookies through your browser settings, but this may affect your experience with the API.')],
                    ['num' => '05', 'title' => __('Third-Party Services'), 'body' => __('The Ryzumi API may contain links to third-party services. We are not responsible for the privacy practices of these services. We encourage users to review the privacy policies of any third-party services before providing any personal information.')],
                    ['num' => '06', 'title' => __('User Rights'), 'body' => __('You have the right to access, correct, or delete your personal information. If you wish to exercise these rights, please contact us through the provided communication channels.')],
                    ['num' => '07', 'title' => __('Changes to Privacy Policy'), 'body' => __('We reserve the right to update or modify this Privacy Policy at any time. Changes to this policy will be reflected on this page with the updated date. We encourage you to periodically review this policy to stay informed about how we protect your information.')],
                ];
            @endphp

            @foreach ($sections as $section)
                <div class="space-y-2 pt-2">
                    <h2 class="text-base font-semibold text-foreground flex items-center gap-2.5">
                        <span class="font-mono text-xs text-muted-foreground">{{ $section['num'] }}</span>
                        <span>{{ $section['title'] }}</span>
                    </h2>
                    <p>{{ $section['body'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
