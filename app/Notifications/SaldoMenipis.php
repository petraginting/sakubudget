<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SaldoMenipis extends Notification
{
    use Queueable;

    protected $message;

    public function __construct($message = 'Saldo kamu hampir habis, segera lakukan top up!')
    {
        $this->message = $message;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'title' => 'Peringatan Keuangan',
            'message' => $this->message,
        ];
    }
}