<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden text-gray-900">

    <!-- Sidebar -->
    <aside class="w-64 bg-white border-r border-gray-200 flex flex-col hidden md:flex">
        <div class="h-16 flex items-center px-6 border-b border-gray-200">
            <span class="text-xl font-bold text-indigo-600">School SaaS</span>
        </div>
        <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">
            <!-- Dashboard Link -->
            <a href="/dashboard" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('dashboard') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                Dashboard
            </a>
            <!-- School Years Link -->
            <a href="/school-years" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('school-years') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                School Years
            </a>
             <!-- Students Link -->
            <a href="/students" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('students') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                Students
            </a>
            <!-- Teachers Link -->
            <a href="/teachers" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('teachers') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                Teachers
            </a>
            <!-- Parents Link -->
            <a href="/parents" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('parents') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                Parents
            </a>
            <!-- Subjects Link -->
            <a href="/subjects" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('subjects') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                Subjects
            </a>
            <!-- Classes Link -->
            <a href="/classes" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('classes') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                Classes
            </a>
            <!-- Enrollments Link -->
            <a href="/enrollments" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('enrollments') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                Enrollments
            </a>
            <!-- Attendance Link -->
            <a href="/attendance" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('attendance') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                Attendance
            </a>
            <!-- Assessments Link -->
            <a href="/assessments" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('assessments') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                Assessments
            </a>
            <!-- Finance Link -->
            <a href="/invoices" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('invoices') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                Finance
            </a>
            <!-- Reports Link -->
            <a href="/reports" class="block px-4 py-2 rounded-lg text-sm font-medium {{ request()->is('reports') ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700 hover:bg-gray-100' }}">
                Reports
            </a>
        </nav>
        <div class="p-4 border-t border-gray-200">
            <form action="/logout" method="POST">
                @csrf
                <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-600 font-medium hover:bg-red-50 rounded-lg">
                    Logout
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col h-screen overflow-hidden">
        <!-- Top Header -->
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-6">
            <h2 class="text-lg font-semibold text-gray-800">{{ $title ?? 'Admin Panel' }}</h2>
            <div class="flex items-center space-x-4">
                {{-- In-app database notifications (absence + payment receipts). --}}
                <livewire:notification-bell />
                <span class="text-sm font-medium text-gray-700">{{ auth()->user()->name }}</span>
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 overflow-y-auto p-6">
            {{ $slot }}
        </main>
    </div>

    @livewireScripts
</body>
</html>