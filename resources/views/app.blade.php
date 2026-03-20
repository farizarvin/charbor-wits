<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        <script>
            if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark')
            } else {
                document.documentElement.classList.remove('dark')
            }
            
            window.onerror = function(msg, url, line, col, error) {
                var errDiv = document.createElement('div');
                errDiv.style = "position: fixed; top: 0; left: 0; right: 0; background: red; color: white; z-index: 99999; padding: 20px; font-family: monospace; font-size: 14px; white-space: pre-wrap;";
                errDiv.innerHTML = "<strong>JS Error:</strong><br>" + msg + "<br><br><strong>Stack:</strong><br>" + (error ? error.stack : 'N/A');
                document.body.appendChild(errDiv);
            };
            window.addEventListener('unhandledrejection', function(event) {
                var errDiv = document.createElement('div');
                errDiv.style = "position: fixed; bottom: 0; left: 0; right: 0; background: orange; color: white; z-index: 99999; padding: 20px; font-family: monospace; font-size: 14px; white-space: pre-wrap;";
                errDiv.innerHTML = "<strong>Unhandled Promise Rejection:</strong><br>" + (event.reason ? event.reason.stack || event.reason : 'N/A');
                document.body.appendChild(errDiv);
            });
        </script>
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased bg-gray-50 dark:bg-gray-950 text-gray-900 dark:text-gray-100">
        @inertia
    </body>
</html>
