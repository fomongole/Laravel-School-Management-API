@php
    $navigation = [
        ['label' => 'Dashboard', 'route' => 'dashboard'],
        ['label' => 'School Years', 'route' => 'school-years'],
        ['label' => 'Students', 'route' => 'students'],
        ['label' => 'Teachers', 'route' => 'teachers'],
        ['label' => 'Parents', 'route' => 'parents'],
        ['label' => 'Subjects', 'route' => 'subjects'],
        ['label' => 'Classes', 'route' => 'classes'],
        ['label' => 'Enrollments', 'route' => 'enrollments'],
        ['label' => 'Attendance', 'route' => 'attendance'],
        ['label' => 'Assessments', 'route' => 'assessments'],
        ['label' => 'Finance', 'route' => 'invoices'],
        ['label' => 'Reports', 'route' => 'reports'],
        ['label' => 'Grading Scale', 'route' => 'grading-scale'],
    ];
@endphp

<nav class="soma-navigation" aria-label="Main navigation">
    <p class="soma-navigation-label">Workspace</p>
    @foreach ($navigation as $item)
        @php($active = request()->routeIs($item['route']))
        <a
            href="{{ route($item['route']) }}"
            class="soma-nav-link"
            @if ($active) aria-current="page" @endif
        >
            {{ $item['label'] }}
        </a>
    @endforeach
</nav>
