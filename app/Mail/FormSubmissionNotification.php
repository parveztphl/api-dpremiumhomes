<?php

namespace App\Mail;

use App\Models\ThplForm;
use App\Models\ThplFormResponse;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FormSubmissionNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $form;
    public $response;

    public function __construct(
        ThplForm $form,
        ThplFormResponse $response
    ) {
        $this->form = $form;
        $this->response = $response;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New Form Submission - ' . $this->form->campaign_name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.form-submission-notification',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}