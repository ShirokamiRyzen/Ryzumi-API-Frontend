<!DOCTYPE html>
<html lang="en" class="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 - Internal Server Error</title>

    <!-- Tailwind CSS and Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body
    class="bg-slate-50 dark:bg-[#0f111a] text-slate-800 dark:text-slate-100 min-h-screen flex items-center justify-center font-sans selection:bg-rose-500/30 overflow-hidden relative">
    <div class="text-center px-4 relative z-10 w-full max-w-2xl">
        <!-- Decorative Glow -->
        <div
            class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[300px] h-[300px] md:w-[500px] md:h-[500px] bg-rose-500/15 rounded-full blur-[100px] -z-10 pointer-events-none">
        </div>

        <h1
            class="text-7xl md:text-9xl font-black text-transparent bg-clip-text bg-gradient-to-r from-rose-500 via-pink-500 to-red-600 drop-shadow-md tracking-tighter font-cute">
            500</h1>

        <h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 dark:text-white mt-2 mb-2 tracking-tight font-cute">Internal Server Error</h2>

        <div class="mt-8 mb-8 mx-auto w-full max-w-lg">
            <div class="p-6 rounded-lg skeuo-card shadow-2xl">
                <p class="text-rose-600 dark:text-rose-400 text-xs font-bold uppercase tracking-[0.2em] mb-3">Server Fault</p>
                <p class="text-slate-700 dark:text-slate-200 text-base md:text-lg font-medium leading-relaxed break-words">
                    Oops! Something went wrong on our end. Our technical team has been notified and is working to resolve the issue.
                </p>
            </div>
        </div>

        <p class="text-slate-600 dark:text-slate-400 mb-8 text-sm md:text-base font-medium leading-relaxed">
            Our server is taking a little nap because it has been thinking about you too much~ <span class="whitespace-nowrap">(。-ω-)zzz</span><br>
            <span class="text-xs text-slate-500 italic">"The server crashed not from the load, but from carrying the weight of the universe... Stay strong, server! <span class="whitespace-nowrap">(ง'̀-'́)ง</span>"</span>
        </p>

        <a href="/"
            class="inline-flex items-center justify-center px-8 py-3.5 rounded-lg btn-skeuo-primary text-white font-bold shadow-lg text-sm tracking-wide gap-2.5">
            <i class="fas fa-house text-base"></i>
            Return Home
        </a>
    </div>

    <!-- Decorative Background Image -->
    <img src="/assets/images/ryzumi/404.webp" alt="Decorative Background"
        class="absolute bottom-0 left-0 w-[100vw] md:w-[45vw] opacity-[0.05] md:opacity-[0.08] pointer-events-none select-none -z-10 object-contain -translate-x-1/4 md:-translate-x-[10%] md:translate-y-[2%] grayscale contrast-200" />
</body>

</html>
