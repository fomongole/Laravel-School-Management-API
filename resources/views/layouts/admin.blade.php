<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
@php
    $pageTitle = $title ?? match (request()->route()?->getName()) {
        'dashboard' => 'Dashboard',
        'school-years' => 'School Years',
        'students' => 'Students',
        'teachers' => 'Teachers',
        'parents' => 'Parents',
        'subjects' => 'Subjects',
        'classes' => 'Classes',
        'enrollments' => 'Enrollments',
        'attendance' => 'Attendance',
        'assessments' => 'Assessments',
        'invoices' => 'Finance',
        'reports' => 'Reports',
        default => 'SOMA SMS',
    };
@endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#176b3a">
    <link rel="icon" type="image/svg+xml" href="{{ asset('soma-mark.svg') }}">
    <title>{{ $pageTitle === 'SOMA SMS' ? $pageTitle : $pageTitle.' | SOMA SMS' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="soma-app-body">
    <div class="flex min-h-screen">
        <aside class="soma-sidebar hidden w-64 shrink-0 flex-col border-r lg:flex">
            <div class="flex h-[4.5rem] items-center border-b border-gray-200 px-6">
                <x-soma-brand :href="route('dashboard')" />
            </div>

            <div class="flex-1 overflow-y-auto px-3 py-6">
                <x-admin-navigation />
            </div>

            <div class="border-t border-gray-200 p-4">
                <x-logout-form />
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="soma-app-header sticky top-0 z-30 flex items-center justify-between border-b px-4 sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <div class="soma-mobile-menu relative lg:hidden">
                        <details>
                            <summary aria-label="Open navigation menu">Menu</summary>
                            <div class="soma-mobile-menu-panel">
                                <x-admin-navigation />
                                <div class="mt-3 border-t border-gray-200 pt-3">
                                    <x-logout-form />
                                </div>
                            </div>
                        </details>
                    </div>
                    <h1 class="truncate text-base font-semibold text-gray-900 sm:text-lg">
                        {{ $pageTitle }}
                    </h1>
                </div>

                <div class="ml-4 flex shrink-0 items-center gap-3 sm:gap-5">
                    <livewire:notification-bell />
                    <span class="hidden max-w-48 truncate text-sm font-medium text-gray-700 sm:inline">
                        {{ auth()->user()->name }}
                    </span>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                {{ $slot }}
                <footer class="mt-10 border-t border-gray-200 py-5 text-center text-xs text-gray-500">
                    SOMA School Management System
                </footer>
            </main>
        </div>
    </div>

    @livewireScripts
</body>
</html>
