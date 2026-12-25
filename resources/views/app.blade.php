<!DOCTYPE html>
<html lang="id" data-theme="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta property="csp-nonce" nonce="{{ Vite::cspNonce() }}">

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        {{-- Before anything is drawn, so a light panel never flashes dark and a folded sidebar never jumps. --}}
        <script nonce="{{ Vite::cspNonce() }}">
            if (localStorage.getItem('theme') === 'light') {
                document.documentElement.dataset.theme = 'light';
            }

            if (localStorage.getItem('sidebar') === 'rail') {
                document.documentElement.dataset.sidebar = 'rail';
            }
        </script>

        @fonts

        @vite(['resources/scss/app.scss', 'resources/js/app.ts'])
        <x-inertia::head>
            <title>{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body>
        <x-inertia::app />
    </body>
</html>
