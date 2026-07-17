<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Forbidden</title>

    <!-- Tailwind CSS and Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
</head>

<body
    class="bg-[#0f172a] min-h-screen flex items-center justify-center font-['Outfit'] selection:bg-amber-500/30 overflow-hidden">
    <div class="text-center px-4 relative z-10 w-full max-w-2xl">
        <!-- Decorative Glow -->
        <div
            class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[300px] h-[300px] md:w-[500px] md:h-[500px] bg-amber-600/20 rounded-full blur-[100px] -z-10 pointer-events-none">
        </div>

        <h1
            class="text-7xl md:text-9xl font-extrabold text-transparent bg-clip-text bg-gradient-to-b from-amber-400 to-amber-800 drop-shadow-2xl tracking-tighter">
            403</h1>

        <h2 class="text-3xl md:text-4xl font-bold text-white mt-2 mb-2 tracking-tight">Access Forbidden</h2>

        <div class="mt-8 mb-8 mx-auto w-full max-w-lg">
            <div class="p-6 rounded-2xl bg-white/5 border border-white/10 backdrop-blur-md shadow-xl">
                <p class="text-amber-300/80 text-xs font-bold uppercase tracking-[0.2em] mb-3">Restricted Area</p>
                <p class="text-slate-100 text-lg md:text-xl font-medium leading-relaxed break-words">
                    @if($exception && $exception->getMessage())
                        {{ $exception->getMessage() }}
                    @else
                        You do not have permission to access the requested URL <span class="text-amber-400">{{ request()->getRequestUri() }}</span> on this server.
                    @endif
                </p>
            </div>
        </div>

        <p class="text-slate-400 mb-8 text-sm md:text-base font-medium leading-relaxed">
            Hayo, what are you trying to peek at? You don't have permission to enter here! <span class="whitespace-nowrap">(*/ω＼*)</span><br>
            <span class="text-xs text-slate-500 italic">"Access to this page is forbidden, just like access to my heart~ <span class="whitespace-nowrap">(〃＞＿＜;〃)</span>"</span>
        </p>

        <a href="/"
            class="inline-flex items-center justify-center px-8 py-3.5 rounded-xl bg-amber-600 text-white font-semibold hover:bg-amber-500 hover:scale-95 active:scale-75 transition-all duration-300 shadow-lg shadow-amber-600/25 group">
            <svg xmlns="http://www.w3.org/2000/svg"
                class="h-5 w-5 mr-2.5 transition-transform group-hover:-translate-x-1" viewBox="0 0 20 20"
                fill="currentColor">
                <path fill-rule="evenodd"
                    d="M9.707 16.707a1 1 0 01-1.414 0l-6-6a1 1 0 010-1.414l6-6a1 1 0 011.414 1.414L5.414 9H17a1 1 0 110 2H5.414l4.293 4.293a1 1 0 010 1.414z"
                    clip-rule="evenodd" />
            </svg>
            Return Home
        </a>
    </div>

    <!-- Decorative Background Image -->
    <img src="/assets/images/ryzumi/404.webp" alt="Decorative Background"
        class="absolute bottom-0 left-0 w-[100vw] md:w-[45vw] opacity-[0.05] md:opacity-[0.08] pointer-events-none select-none -z-10 object-contain -translate-x-1/4 md:-translate-x-[10%] md:translate-y-[2%] sepia brightness-50" />
</body>

</html>
