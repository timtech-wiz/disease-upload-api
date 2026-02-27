<?php

namespace App\Mail;

use App\Models\CsvUpload;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UploadSummaryMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public CsvUpload $csvUpload,
        public array     $summary
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "CSV Upload Summary - {$this->csvUpload->file_name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.upload-summary',
            with: [
                'csvUpload' => $this->csvUpload,
                'summary'   => $this->summary,
            ],
        );
    }
}
