<form action="{{ route('logout') }}" method="POST" novalidate>
    @csrf
    <button
        type="submit"
        class="w-full rounded-lg px-3 py-2 text-left text-sm font-semibold text-red-700 transition hover:bg-red-50"
    >
        Sign out
    </button>
</form>
