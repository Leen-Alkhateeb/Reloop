<?php
namespace App\Mail;
use App\Models\Submission;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class NewInspectionMail extends Mailable
{
    use Queueable, SerializesModels;
    public function __construct(public Submission $submission){}
    public function build()
    {
        $locale=$this->submission->user?->profile?->locale ?? config('app.locale');
        return $this->locale($locale)
            ->subject(__('emails.new_inspection_subject', [], $locale))
            ->view('emails.new-inspection');
    }
}
