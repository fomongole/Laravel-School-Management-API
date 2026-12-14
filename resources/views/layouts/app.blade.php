<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#176b3a">
    <link rel="icon" type="image/svg+xml" href="{{ asset('soma-mark.svg') }}">
    <title>SOMA SMS</title>
    
    <!-- This loads the Tailwind CSS compiled by Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    @livewireStyles
</head>
<body class="bg-gray-100 text-gray-900">
    {{ $slot }}
    @livewireScripts
</body>
</html>