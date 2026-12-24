<?php

namespace App\Actions\Community;

use App\Models\Cart;
use App\Models\Favorite;
use App\Models\LessonNote;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Notifications\Transactional;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * KVKK hesap kapatma onayı: kişisel veriler silinir/maskelenir, hesap kapatılır (yumuşak silme, giriş yapılamaz).
 * Siparişler, ödemeler, faturalar, biletler ve onay (consent) kayıtları yasal saklama için korunur;
 * siparişlerdeki fatura/teslimat anlık görüntüsü siparişte kalır.
 */
class AnonymizeUser
{
    public function handle(User $user): User
    {
        $oldEmail = $user->email;
        $oldName = $user->name;
        $avatar = $user->avatar_path;

        DB::transaction(function () use ($user, $oldEmail) {
            $user->forceFill([
                'name' => __('Silinmiş kullanıcı #:id', ['id' => $user->id]),
                'email' => 'silinmis-'.$user->id.'-'.Str::lower(Str::random(6)).'@anonim.invalid',
                'phone' => null,
                'bio' => null,
                'avatar_path' => null,
                'password' => Str::random(40),
                'remember_token' => null,
                'email_verification_code' => null,
                'payout_iban' => null,
                'payout_holder' => null,
                'admin_note' => null,
                'deletion_reason' => null,
                'anonymized_at' => now(),
            ])->save();

            $user->syncRoles([]);

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }
            DB::table('password_reset_tokens')->where('email', $oldEmail)->delete();
            Cart::where('user_id', $user->id)->delete();
            Favorite::where('user_id', $user->id)->delete();
            LessonNote::where('user_id', $user->id)->delete();
            NewsletterSubscriber::where('email', strtolower($oldEmail))->delete();

            $user->delete();
        });

        if ($avatar) {
            Storage::disk('public_uploads')->delete($avatar);
        }

        // Son bilgilendirme eski adrese (kuyrukta); bu adres sistemde artık tutulmuyor.
        if (filter_var($oldEmail, FILTER_VALIDATE_EMAIL)) {
            Notification::route('mail', $oldEmail)->notify(new Transactional('account_closed', __('Hesabınız kapatıldı'), [
                __('Merhaba :name, hesap kapatma talebiniz onaylandı ve kişisel verileriniz silindi.', ['name' => $oldName]),
                __('Yasal saklama süresi boyunca yalnız sipariş ve fatura kayıtları tutulur.'),
            ]));
        }

        return $user;
    }
}
