<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SupportRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $senderName,
        public string $senderEmail,
        public string $issueSubject,
        public string $issueMessage,
    ) {
    }

    public function build(): self
    {
        return $this->replyTo($this->senderEmail, $this->senderName)
            ->subject('RELOOP Support: '.$this->issueSubject)
            ->view('emails.support-request');
    }
}
