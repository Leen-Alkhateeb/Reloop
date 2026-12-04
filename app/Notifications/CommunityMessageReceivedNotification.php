<?php

namespace App\Notifications;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CommunityMessageReceivedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private Conversation $conversation,
        private User $sender,
        private Message $message,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'community_message',
            'title' => __('ui.new_message_from', ['name' => $this->sender->display_name]),
            'body' => $this->message->body,
            'url' => route('user.conversations.show', $this->conversation),
        ];
    }
}
