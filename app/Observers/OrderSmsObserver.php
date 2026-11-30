<?php

namespace App\Observers;

use App\Models\Order;
use App\Services\IprogSmsService;
use Illuminate\Support\Facades\DB;

class OrderSmsObserver
{
    public function created(Order $order): void
    {
        if (! $order->sms_notifications_enabled) {
            return;
        }

        $orderId = $order->id;

        DB::afterCommit(function () use ($orderId): void {
            $order = Order::find($orderId);

            if ($order?->sms_notifications_enabled) {
                app(IprogSmsService::class)->sendOrderConfirmation($order);
            }
        });
    }

    public function updated(Order $order): void
    {
        if (! $order->sms_notifications_enabled) {
            return;
        }

        $statusChanged = $order->wasChanged('status');
        $paymentStatusChanged = $order->wasChanged('payment_status');

        if (! $statusChanged && ! $paymentStatusChanged) {
            return;
        }

        $orderId = $order->id;
        $status = $order->status;
        $paymentStatus = $order->payment_status;

        DB::afterCommit(function () use ($orderId, $statusChanged, $paymentStatusChanged, $status, $paymentStatus): void {
            $order = Order::find($orderId);

            if (! $order?->sms_notifications_enabled) {
                return;
            }

            $sms = app(IprogSmsService::class);

            if ($paymentStatusChanged) {
                $sms->sendPaymentUpdate($order, $paymentStatus);
            }

            if ($statusChanged) {
                if (in_array($status, ['shipped', 'in_transit', 'out_for_delivery', 'to_receive', 'delivered'], true)) {
                    $sms->sendDeliveryUpdate($order, $status);
                } else {
                    $sms->sendOrderStatusUpdate($order, $status);
                }
            }
        });
    }
}
