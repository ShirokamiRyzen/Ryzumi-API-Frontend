<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="Ryzumi Rest API | Unlimited">
    <meta property="og:description" content="Free Rest API for everyone without limit.">
    <meta property="og:image" content="/favicon.ico">
    <meta name="keywords" content="API, Development, Apps, Website, AI Image, AI Conversation">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>Ryzumi Rest API | Documentation</title>
    <link rel="icon" href="/favicon.ico">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist+Mono:wght@400;500;600&family=Geist:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Swagger UI CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/swagger-ui/5.18.2/swagger-ui.css">

    <!-- Custom Swagger Search styling -->
    <link rel="stylesheet" href="/assets/css/swagger-search.css?v=2">

    <style>
        .swagger-ui .topbar { display: none !important; }
        .swagger-ui .response-col_links { display: none; }

        .swagger-ui {
            font-family: 'Geist', system-ui, -apple-system, sans-serif !important;
        }
        .swagger-ui .info .title {
            font-family: 'Geist', system-ui, -apple-system, sans-serif !important;
            letter-spacing: -0.025em;
        }
        .swagger-ui code, .swagger-ui pre {
            font-family: 'Geist Mono', ui-monospace, monospace !important;
        }

        /* Clean Shadcn Topbar */
        .custom-topbar .topbar-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            max-width: 1280px;
            margin: 0 auto;
            gap: 16px;
            padding: 0 12px;
        }
        .topbar-brand {
            display: flex;
            align-items: center;
            gap: 8px;
            font-family: 'Geist', system-ui, sans-serif;
            font-weight: 600;
            font-size: 15px;
            letter-spacing: -0.02em;
            color: #09090b;
            text-decoration: none;
            white-space: nowrap;
            transition: opacity 0.15s;
        }
        .dark-mode .topbar-brand {
            color: #fafafa;
        }
        .topbar-brand:hover { opacity: 0.8; }
        .topbar-brand .brand-label { display: none; }
        @media (min-width: 640px) {
            .topbar-brand .brand-label { display: inline; }
        }
        .topbar-search {
            flex: 1;
            max-width: 560px;
            display: flex;
            justify-content: center;
        }
        .topbar-search input { width: 100%; }
        .topbar-dashboard {
            display: flex;
            align-items: center;
            gap: 6px;
            font-family: 'Geist', system-ui, sans-serif;
            font-weight: 500;
            font-size: 13px;
            background: #18181b;
            color: #fafafa;
            border: 1px solid #18181b;
            padding: 7px 14px;
            border-radius: 6px;
            text-decoration: none;
            white-space: nowrap;
            transition: opacity 0.15s, background-color 0.15s;
        }
        .dark-mode .topbar-dashboard {
            background: #fafafa;
            color: #09090b;
            border-color: #fafafa;
        }
        .topbar-dashboard:hover { opacity: 0.9; }
        .topbar-dashboard .dash-label { display: none; }
        @media (min-width: 768px) {
            .topbar-dashboard .dash-label { display: inline; }
        }
    </style>
    @include('partials.anti-debugger')
</head>

<body>
    <!-- Custom Header Navigation / Search Bar -->
    <div class="custom-topbar">
        <div class="topbar-inner">
            <!-- Logo / Back to Home link -->
            <a href="/" class="topbar-brand">
                <i class="fas fa-home"></i>
                <span class="brand-label">Ryzumi API</span>
            </a>

            <!-- Search bar -->
            <div class="topbar-search">
                <input type="text" id="custom-search-input" placeholder="Find endpoint...">
            </div>

            <!-- Dashboard Link -->
            <a href="/dashboard" class="topbar-dashboard">
                <i class="fas fa-gauge-high"></i>
                <span class="dash-label">Dashboard</span>
            </a>
        </div>
    </div>

    <!-- Swagger UI Render Target -->
    <div id="swagger-ui"></div>

    <!-- Swagger UI JavaScript Dependencies -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/swagger-ui/5.18.2/swagger-ui-bundle.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/swagger-ui/5.18.2/swagger-ui-standalone-preset.js"></script>

    <!-- Seasonal Overlay -->
    <script src="/assets/javascript/seasonal-overlay.js"></script>

    <script>
        window.onload = function() {
            // Build the Swagger UI referencing the proxied route list
            const ui = SwaggerUIBundle({
                url: "/api/misc/api-route-list?t=" + new Date().getTime(),
                dom_id: '#swagger-ui',
                deepLinking: true,
                validatorUrl: null,
                presets: [
                    SwaggerUIBundle.presets.apis,
                    SwaggerUIStandalonePreset
                ],
                plugins: [
                    SwaggerUIBundle.plugins.DownloadUrl
                ],
                layout: "StandaloneLayout",
                displayRequestDuration: true,
                filter: false,
                operationsSorter: 'alpha'
            });
            window.ui = ui;

            // Theme Management & Detection
            function getTheme() {
                const cookieTheme = document.cookie.split('; ').find(row => row.startsWith('theme='));
                if (cookieTheme) {
                    return cookieTheme.split('=')[1];
                }
                if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    return 'dark';
                }
                return 'light';
            }

            function applyTheme() {
                const currentTheme = getTheme();
                if (currentTheme === 'dark') {
                    document.documentElement.classList.add('dark-mode', 'dark');
                    document.body.classList.add('dark-mode', 'dark');
                    document.documentElement.classList.remove('light-mode', 'light');
                    document.body.classList.remove('light-mode', 'light');
                } else {
                    document.documentElement.classList.add('light-mode', 'light');
                    document.body.classList.add('light-mode', 'light');
                    document.documentElement.classList.remove('dark-mode', 'dark');
                    document.body.classList.remove('dark-mode', 'dark');
                }
            }

            applyTheme();

            // Watch for theme preference change
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', applyTheme);
            window.addEventListener('storage', (e) => {
                if (e.key === 'theme') {
                    applyTheme();
                }
            });

            // Periodically sync theme from cookie/localStorage
            setInterval(applyTheme, 1000);

            // Search Filter Logic for Endpoint Cards
            const input = document.getElementById("custom-search-input");
            input?.addEventListener("input", function () {
                const q = input.value.toLowerCase();
                document.querySelectorAll(".opblock").forEach(block => {
                    const match = block.innerText.toLowerCase().includes(q);
                    block.style.display = match || q === "" ? "block" : "none";
                });
            });
        };
    </script>
</body>

</html>
