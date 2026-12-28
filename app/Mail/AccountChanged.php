<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Mail\Factory;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\SentMessage;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Hinweis, dass jemand anderes das Konto geändert hat (Auflage 12). Bewusst ohne Namen, Art der Änderung und Link: Eine
 * E-Mail ist unverschlüsselt, und ein Link wäre eine Vorlage für Phishing. Verschlüsselt in der Warteschlange.
 */
class AccountChanged extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> Sekunden bis zum nächsten Versuch */
    public array $backoff = [60, 300, 1800, 7200];

    /**
     * Die Antwort des Mailservers nennt oft die Adresse und stünde sonst 30 Tage in failed_jobs.
     *
     * @param  Factory|Mailer  $mailer
     */
    public function send($mailer): ?SentMessage
    {
        try {
            return parent::send($mailer);
        } catch (TransportExceptionInterface $exception) {
            throw new RuntimeException('Hinweis zum Konto nicht versendet: '.class_basename($exception));
        }
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Ihr Konto in EduKSX-Staffing wurde geändert');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.account-changed');
    }
}
