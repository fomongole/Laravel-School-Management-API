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
