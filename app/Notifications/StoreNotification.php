<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StoreNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $message,
        public ?string $actionUrl = null,
        public ?string $actionText = null,
        public string $category = 'general',
        public bool $mandatory = false,
        public string $icon = 'bell',
        public string $level = 'info',
    ) {}

    /**
     * Deliver via database and mail, honoring user preferences except for mandatory
     * transactional/security notifications which can never be disabled.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $prefs = $notifiable instanceof User ? $notifiable->preference() : null;

        $channels = [];
        if ($prefs === null || $prefs->allowsDatabase($this->category, $this->mandatory)) {
            $channels[] = 'database';
        }

        if ($prefs === null || $prefs->allowsMail($this->category, $this->mandatory)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    /**
     * In-app notifications are written immediately so the bell works without a queue
     * worker; only e-mail delivery is queued.
     *
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'body' => $this->message,
            'action_url' => $this->actionUrl,
            'url' => $this->actionUrl,
            'action_text' => $this->actionText,
            'category' => $this->category,
            'icon' => $this->icon,
            'level' => $this->level,
            'mandatory' => $this->mandatory,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $storeName = (string) setting('store_name', 'Mero Bazaar');
        $mail = (new MailMessage)
            ->subject($this->title.' — '.$storeName)
            ->greeting('Hello '.($notifiable->name ?? 'there').',')
            ->line($this->message);

        if ($this->actionUrl) {
            $url = str_starts_with($this->actionUrl, 'http') ? $this->actionUrl : url($this->actionUrl);
            $mail->action($this->actionText ?: 'View Details', $url);
        }

        return $mail
            ->line('Thank you for choosing '.$storeName.' — Your Market, Your Choice.')
            ->salutation('Regards, '.$storeName.' Team');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}
