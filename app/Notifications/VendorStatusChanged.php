<?php

namespace App\Notifications;

use App\Enums\VendorStatus;
use App\Models\Vendor;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VendorStatusChanged extends Notification
{
    public function __construct(private Vendor $vendor) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $shop = ['shop' => $this->vendor->shop_name];
        $mail = (new MailMessage)->greeting(__('Hello :name,', ['name' => $notifiable->name]));

        if ($this->vendor->status === VendorStatus::Approved) {
            return $mail
                ->subject(__('Your shop was approved'))
                ->line(__(':shop was approved and can now sell.', $shop));
        }

        return $mail
            ->subject(__('Your shop was rejected'))
            ->line(__(':shop was rejected.', $shop))
            ->line(__('Reason: :reason', ['reason' => $this->vendor->rejection_reason]));
    }
}