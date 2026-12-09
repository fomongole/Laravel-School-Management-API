<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\AttendanceRecord;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StudentAbsentNotification extends Notification
{
    use Queueable;

    public function __construct(private AttendanceRecord $attendance) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'student_absent',
            'message' => "{$this->attendance->student->name} was marked absent on {$this->attendance->date->format('Y-m-d')}.",
            'attendance_id' => $this->attendance->id,
            'student_id' => $this->attendance->student_id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Absence Notification')
            ->greeting("Hello {$notifiable->name},")
            ->line("{$this->attendance->student->name} was marked absent on {$this->attendance->date->format('M d, Y')}.")
            ->line('If this is unexpected, please contact the school.')
            // Link to the authenticated web UI; the API has no attendance GET route.
            ->action('View Attendance', url('/attendance'));
    }
}
