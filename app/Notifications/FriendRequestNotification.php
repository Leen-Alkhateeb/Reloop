<?php
namespace App\Notifications;
use App\Models\Friendship;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

class FriendRequestNotification extends Notification
{
    public function __construct(public Friendship $friendship){}
    public function via(object $notifiable): array{return ['database'];}
    public function toDatabase(object $notifiable): array
    {
        $locale=$notifiable->profile?->locale??config('app.locale');
        return [
            'title'=>Lang::get('ui.friend_request_notification_title',[],$locale),
            'body'=>Lang::get('ui.friend_request_notification_body',['name'=>$this->friendship->requester->name],$locale),
            'url'=>route('community'),
        ];
    }
}
