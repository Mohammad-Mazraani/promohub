<?php

namespace App\Notifications;

use App\Enums\DeliveryStatus;
use App\Models\Order;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusChanged extends Notification
{
    public function __construct(private Order $order, private DeliveryStatus $status) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $number = ['number' => $this->order->order_number];

        [$subject, $line] = match ($this->status) {
            DeliveryStatus::Shipped => [
                __('Order :number was shipped', $number),
                __('Order :number is on its way.', $number),
            ],
            DeliveryStatus::Delivered => [
                __('Order :number was delivered', $number),
                __('Order :number was delivered and paid.', $number),
            ],
            DeliveryStatus::Cancelled => [
                __('Order :number was cancelled', $number),
                __('Order :number was cancelled successfully.', $number),
            ],
        };

        return (new MailMessage)
            ->subject($subject)
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line($line);
    }
}