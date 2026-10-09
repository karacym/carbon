<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmailTurkish extends VerifyEmail
{
    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable): MailMessage
    {
        $verificationUrl = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject('E-posta Adresinizi Doğrulayın')
            ->greeting('Merhaba!')
            ->line('**' . config('app.name') . '** sistemine kayıt olduğunuz için teşekkür ederiz.')
            ->line('Hesabınızı aktif etmek için lütfen aşağıdaki butona tıklayarak e-posta adresinizi doğrulayın.')
            ->action('E-posta Adresimi Doğrula', $verificationUrl)
            ->line('Bu doğrulama linki **60 dakika** içinde geçerliliğini yitirecektir.')
            ->line('Eğer bu hesabı siz oluşturmadıysanız, herhangi bir işlem yapmanıza gerek yoktur.')
            ->salutation('Saygılarımızla,<br>' . config('app.name') . ' Ekibi');
    }
}
