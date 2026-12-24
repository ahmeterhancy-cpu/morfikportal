<?php

namespace App\Actions\Community;

use App\Enums\ContactStatus;
use App\Models\ContactMessage;
use App\Models\User;
use App\Notifications\Transactional;
use Illuminate\Support\Facades\Notification;

/** İletişim mesajını e-postayla yanıtla (kuyrukta). Yanıt metni mesajda saklanır, durum "Yanıtlandı" olur. */
class ReplyContactMessage
{
    public function handle(ContactMessage $message, User $by, string $body): void
    {
        $body = trim($body);
        $message->update(['reply_body' => $body, 'replied_at' => now(), 'replied_by' => $by->id, 'status' => ContactStatus::Replied]);

        $subject = $message->subject ? __('Yanıt: :s', ['s' => $message->subject]) : __('Mesajınıza yanıt');
        $lines = array_merge(
            preg_split('/\R{2,}/', $body) ?: [$body],
            ['— '.setting('site.name', config('app.name'))],
            [__('Mesajınız (:d): :m', ['d' => $message->created_at->format('d.m.Y H:i'), 'm' => str($message->message)->limit(300)])],
        );

        Notification::route('mail', $message->email)->notify(new Transactional('contact_reply', $subject, $lines));
    }
}
