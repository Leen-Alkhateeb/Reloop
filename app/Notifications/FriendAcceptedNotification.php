<?php
namespace App\Notifications;
use App\Models\Friendship;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

class FriendAcceptedNotification extends Notification
{
    public function __construct(public Friendship $friendship){}
    public function via(object $notifiable): array{return ['database'];}
    public function toDatabase(object $notifiable): array
    {
        $locale=$notifiable->profile?->locale??config('app.locale');
        return [
            'title'=>Lang::get('ui.friend_accepted_notification_title',[],$locale),
            'body'=>Lang::get('ui.friend_accepted_notification_body',['name'=>$this->friendship->recipient->name],$locale),
            'url'=>route('user.conversations'),
        ];
    }
}
