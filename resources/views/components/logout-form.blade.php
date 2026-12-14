@php($dialogId = 'logout-dialog-'.Illuminate\Support\Str::lower(Illuminate\Support\Str::random(6)))

<div x-data="{ confirmLogout: false }" @keydown.escape.window="confirmLogout = false">
    <form x-ref="logoutForm" action="{{ route('logout') }}" method="POST" novalidate>
        @csrf
        <button
            type="button"
            x-ref="logoutTrigger"
            @click="confirmLogout = true; $nextTick(() => $refs.logoutCancel?.focus())"
            class="w-full rounded-lg px-3 py-2 text-left text-sm font-semibold text-red-700 transition hover:bg-red-50"
        >
            Sign out
        </button>
    </form>

    <template x-teleport="body">
        <div
            x-show="confirmLogout"
            x-cloak
            x-trap.noscroll="confirmLogout"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="{{ $dialogId }}-title"
            aria-describedby="{{ $dialogId }}-description"
            @click.self="confirmLogout = false; $refs.logoutTrigger?.focus()"
        >
            <div class="w-full max-w-sm rounded-lg border border-border bg-white p-5 shadow-xl">
                <div class="flex items-start gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-700" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 3.5v7M10 13.5h.01" />
                        </svg>
                    </span>
                    <div>
                        <h2 id="{{ $dialogId }}-title" class="text-base font-semibold text-gray-900">Sign out of SOMA SMS?</h2>
                        <p id="{{ $dialogId }}-description" class="mt-1.5 text-sm text-gray-600">
                            You will need to sign in again to manage school records.
                        </p>
                    </div>
                </div>

                <div class="mt-5 flex justify-end gap-3">
                    <button
                        type="button"
                        x-ref="logoutCancel"
                        @click="confirmLogout = false; $refs.logoutTrigger?.focus()"
                        class="rounded-md border border-border bg-white px-3.5 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        @click="$refs.logoutForm.submit()"
                        class="rounded-md bg-red-600 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-red-700"
                    >
                        Sign out
                    </button>
                </div>
            </div>
        </div>
    </template>
</div>
