<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskCreatedNotification extends Notification
{
    use Queueable;

    public function __construct(private Task $task)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage())
            ->subject('Новая задача: ' . $this->task->title)
            ->line('Статус: ' . $this->task->status)
            ->line('Дата завершения: ' . ($this->task->due_date?->format('Y-m-d') ?? 'не указана'))
            ->line('Исполнитель: ' . ($this->task->executor?->name ?? 'не назначен'))
            ->line('Создатель: ' . ($this->task->creator?->name ?? 'неизвестно'))
            ->action('Открыть задачу', url('/tasks/' . $this->task->id));

        if ($this->task->description) {
            $message->line('Описание: ' . $this->task->description);
        }

        return $message;
    }
}
