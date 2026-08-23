<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PlaceMilestoneMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $user;
    public $totalViews;

    public function __construct(User $user, int $totalViews)
    {
        $this->user = $user;
        $this->totalViews = $totalViews;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tuyệt vời! Các địa điểm bạn chia sẻ đã đạt cột mốc mới 🎉',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.places-milestone',
        );
    }
}
