<?php
namespace App\Notifications;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
class ConversationViolationNotification extends Notification
{
    use Queueable;
    public function __construct(private Conversation $conversation, private User $sender) {}
    public function via(object $notifiable): array { return ['database']; }
    public function toArray(object $notifiable): array { return ['title'=>'محاولة تواصل خارج الموقع','body'=>'رصدنا رسالة مخالفة من '.$this->sender->name,'url'=>route('admin.community.violations')]; }
}
