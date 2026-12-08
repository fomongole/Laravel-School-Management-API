<?php

use Livewire\Component;

new class extends Component {
    public $isOpen = false;

    public function markAsRead($notificationId)
    {
        $notification = auth()->user()->notifications()->find($notificationId);
        if ($notification) {
            $notification->markAsRead();
        }
    }

    public function markAllAsRead()
    {
        auth()->user()->unreadNotifications->markAsRead();
    }

    public function render()
    {
        return $this->view([
            'unreadCount' => auth()->user()->unreadNotifications->count(),
            'notifications' => auth()->user()->notifications()->take(5)->get(),
        ]);
    }
};
?>

<!-- We use wire:poll.15s to auto-refresh the component every 15 seconds -->
<div class="relative" wire:poll.15s>
    <!-- The Bell Button -->
    <button wire:click="$toggle('isOpen')" class="relative p-2 text-gray-400 hover:text-gray-500 focus:outline-none transition ease-in-out duration-150">
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>
        @if($unreadCount > 0)
            <span class="absolute top-0 right-0 inline-flex items-center justify-center px-2 py-1 text-xs font-bold leading-none text-white transform translate-x-1/2 -translate-y-1/2 bg-red-600 rounded-full">
                {{ $unreadCount }}
            </span>
        @endif
    </button>

    <!-- The Dropdown Menu -->
    @if($isOpen)
        <div class="origin-top-right absolute right-0 mt-2 w-80 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 z-50">
            <div class="flex justify-between items-center px-4 py-2 border-b border-gray-100 bg-gray-50 rounded-t-md">
                <span class="text-sm font-medium text-gray-700">Notifications</span>
                @if($unreadCount > 0)
                    <button wire:click="markAllAsRead" class="text-xs text-indigo-600 hover:underline">Mark all read</button>
                @endif
            </div>
            <div class="max-h-64 overflow-y-auto">
                @forelse($notifications as $notification)
                    <div class="px-4 py-3 border-b border-gray-100 hover:bg-gray-50 {{ $notification->read_at ? 'opacity-60' : 'bg-blue-50/30' }}">
                        <p class="text-sm text-gray-800">{{ $notification->data['message'] ?? 'New notification' }}</p>
                        <p class="text-xs text-gray-500 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                        @if(!$notification->read_at)
                            <button wire:click="markAsRead('{{ $notification->id }}')" class="text-xs text-indigo-600 mt-1 hover:underline">Mark read</button>
                        @endif
                    </div>
                @empty
                    <div class="px-4 py-6 text-center text-sm text-gray-500">No notifications yet.</div>
                @endforelse
            </div>
        </div>
    @endif
</div>