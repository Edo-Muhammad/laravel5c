<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Pemberitahuan di dalam aplikasi; $path adalah halaman yang dibuka saat diklik. */
class CourtsideNotice extends Notification
{
    public function __construct(private string $message, private string $path) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array{message: string, path: string} */
    public function toArray(object $notifiable): array
    {
        return ['message' => $this->message, 'path' => $this->path];
    }
}
