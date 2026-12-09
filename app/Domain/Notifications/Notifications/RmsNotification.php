<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Notifications;

use App\Domain\MasterData\Support\Branding;
use App\Domain\Users\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// FR-NT-01: in-app untuk semua pengguna, email hanya bila pengguna punya alamat email.
// Teks disimpan sudah jadi agar daftar notifikasi tetap terbaca walau datanya kemudian berubah atau dihapus.
abstract class RmsNotification extends Notification implements ShouldQueue
{
    use Queueable;

    abstract public function kind(): string;

    abstract public function title(): string;

    abstract public function body(): string;

    abstract public function url(): string;

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return filled($notifiable->email) ? ['database', 'mail'] : ['database'];
    }

    /**
     * Notifikasi in-app disimpan langsung; hanya email yang menunggu queue worker.
     *
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    /**
     * @return array{kind: string, title: string, body: string, url: string}
     */
    public function toArray(User $notifiable): array
    {
        return [
            'kind' => $this->kind(),
            'title' => $this->title(),
            'body' => $this->body(),
            'url' => $this->url(),
        ];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject($this->title())
            ->greeting(__('notifications.mail.greeting', ['name' => $notifiable->name]))
            ->line($this->body())
            ->action(__('notifications.mail.open'), $this->url())
            ->salutation(__('notifications.mail.salutation', ['app' => Branding::current()->shortName]));
    }
}
