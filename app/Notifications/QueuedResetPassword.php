<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/** Laravel'in parola sıfırlama e-postası varsayılan olarak kuyruksuz; SMTP hatasında istek 500 verirdi. */
class QueuedResetPassword extends ResetPassword implements ShouldQueue
{
    use Queueable;
}
