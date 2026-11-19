<!DOCTYPE html>
<html lang="en" class="{{ (request()->cookie('theme', 'dark') === 'dark') ? 'dark' : '' }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Forbidden</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist+Mono:wght@400;500;600&family=Geist:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body class="bg-background text-foreground min-h-screen flex items-center justify-center font-sans antialiased p-4">
    <div class="w-full max-w-md text-center space-y-6">
        <div class="space-y-2">
            <p class="font-mono text-sm font-medium text-amber-500">403</p>
            <h1 class="text-3xl font-semibold tracking-tight text-foreground">Access Forbidden</h1>
        </div>

        <div class="rounded-lg border border-border bg-card p-5 text-left space-y-2">
            <p class="text-xs font-mono uppercase tracking-wider text-muted-foreground">Restricted Area</p>
            <p class="text-sm text-muted-foreground leading-relaxed break-words">
                @if($exception && $exception->getMessage())
                    {{ $exception->getMessage() }}
                @else
                    You do not have permission to access <code class="px-1.5 py-0.5 rounded bg-muted text-foreground font-mono text-xs">{{ request()->getRequestUri() }}</code> on this server.
                @endif
            </p>
        </div>

        <div>
            <a href="/"
                class="h-10 px-5 rounded-md bg-primary text-primary-foreground hover:opacity-90 font-medium text-sm inline-flex items-center justify-center gap-2 transition-opacity">
                <i class="fas fa-arrow-left text-xs"></i>
                <span>Return Home</span>
            </a>
        </div>
    </div>
</body>

</html>
