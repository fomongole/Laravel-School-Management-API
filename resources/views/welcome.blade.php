<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#176b3a">
    <title>{{ config('app.name', 'SOMA SMS') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <main class="soma-auth-shell">
        <section class="soma-auth-card">
            <x-soma-brand />
            <h1>SOMA School Management System</h1>
            <p class="soma-auth-intro">A clearer way to manage your school community and everyday operations.</p>
            <a href="{{ route('login') }}" class="soma-auth-submit mt-8 text-center no-underline">Sign in to your account</a>
            <footer class="soma-auth-footer">SOMA School Management System</footer>
        </section>
    </main>
</body>
</html>
