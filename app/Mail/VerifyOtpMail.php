<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VerifyOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $otp;
    public string $projectName;
    public ?string $customSubject;

    /**
     * Create a new message instance.
     */
    public function __construct(string $otp, string $projectName = 'The Premium Homes LTD', ?string $customSubject = null)
    {
        $this->otp = $otp;
        $this->projectName = $projectName;
        $this->customSubject = $customSubject;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $fromAddress = env('FORM_MAIL_FROM_ADDRESS', config('mail.from.address'));
        $fromName = $this->projectName;

        return new Envelope(
            from: new \Illuminate\Mail\Mailables\Address($fromAddress, $fromName),
            subject: $this->customSubject ?? "Your Email Verification Code - {$this->projectName}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.verify-otp',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}

