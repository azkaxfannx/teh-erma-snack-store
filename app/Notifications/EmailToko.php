<?php

namespace App\Notifications;

use App\Support\EmailAman;
use App\Support\Settings;
use Filament\Notifications\Notification as PanelNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifier;
use Throwable;

/**
 * Salinan email dari notifikasi lonceng panel (AdminAlert) ke email toko (Pengaturan Toko store.email): judul, isi, dan
 * link-nya sama persis dengan yang di panel, jadi dua kanal tidak pernah beda isi. Lewat antrean.
 */
class EmailToko extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $judul,
        public ?string $isi = null,
        public ?string $tombolLabel = null,
        public ?string $tombolUrl = null,
    ) {}

    /** Antrekan salinan email dari notifikasi panel. Tanpa email toko di pengaturan: tidak dikirim. */
    public static function dariPanel(PanelNotification $notifikasi): void
    {
        $email = trim((string) Settings::get('store.email'));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        [$label, $url] = [null, null];
        try {
            foreach ($notifikasi->getActions() as $aksi) {
                if (method_exists($aksi, 'getUrl') && ($url = $aksi->getUrl())) {
                    $label = (string) $aksi->getLabel();
                    break;
                }
            }
        } catch (Throwable) {
            // tanpa tombol pun email tetap berguna
        }

        $judul = (string) $notifikasi->getTitle();
        EmailAman::kirim(
            fn () => Notifier::route('mail', $email)->notify(new self($judul, $notifikasi->getBody(), $label, $url)),
            'email toko: '.$judul,
        );
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $pesan = (new MailMessage)
            ->subject($this->judul)
            ->greeting($this->judul);

        if (filled($this->isi)) {
            $pesan->line($this->isi);
        }
        if ($this->tombolUrl) {
            $pesan->action($this->tombolLabel ?: 'Buka panel', $this->tombolUrl);
        }

        return $pesan->salutation('Email otomatis dari panel '.Settings::storeName().'.');
    }
}
