<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Inquiry;
use App\Models\Notification;
use App\Models\Order;
use App\Models\User;

class OrderMessageService
{
    public function sendNewOrderMessages(Order $order): void
    {
        $order->loadMissing(['items.product', 'user']);
        $customer = $order->user;

        if (! $customer) {
            return;
        }

        $itemsBySeller = $order->items
            ->filter(fn ($item) => $item->product?->seller_id !== null)
            ->groupBy(fn ($item) => (int) $item->product->seller_id);

        foreach ($itemsBySeller as $sellerId => $items) {
            $seller = User::query()
                ->whereKey($sellerId)
                ->where('role', 'seller')
                ->first();

            if (! $seller || $seller->is($customer)) {
                continue;
            }

            $itemLines = $items->map(function ($item): string {
                $productName = $item->product?->name ?? 'Product';

                return sprintf(
                    '- %s x %d @ ₱%s = ₱%s',
                    $productName,
                    (int) $item->quantity,
                    number_format((float) $item->price, 2),
                    number_format((float) $item->subtotal, 2),
                );
            });

            $message = implode("\n", [
                'New order ' . $order->order_number,
                'Status: ' . ucfirst(str_replace('_', ' ', (string) $order->status)),
                'Fulfillment: ' . $order->shippingMethodLabel(),
                ($order->isFarmPickup() ? 'Pickup reference: ' : 'Tracking number: ') . $order->tracking_number,
                $order->isFarmPickup() ? 'Pickup location and schedule will be coordinated by the seller.' : 'Shipping charge: ₱' . number_format((float) $order->shipping, 2),
                'Customer: ' . $order->full_name,
                'Payment: ' . $this->paymentLabel($order),
                'Products:',
                ...$itemLines->all(),
                'Your items subtotal: ₱' . number_format((float) $items->sum('subtotal'), 2),
                'Open Seller Dashboard > Orders to view the full order.',
            ]);

            $this->sendDirectMessage($customer, $seller, $order, $message);

            Notification::create([
                'user_id' => $seller->id,
                'type' => 'message',
                'title' => 'New order from ' . $customer->name,
                'message' => 'Order ' . $order->order_number . ' is ' . strtolower(ucfirst(str_replace('_', ' ', (string) $order->status))) . '. Open Messages to view the item details.',
                'order_id' => $order->id,
            ]);
        }
    }

    private function sendDirectMessage(User $sender, User $recipient, Order $order, string $message): void
    {
        $firstUserId = min($sender->id, $recipient->id);
        $secondUserId = max($sender->id, $recipient->id);
        $threadKey = 'users:' . $firstUserId . ':' . $secondUserId;
        $conversation = Conversation::query()
            ->where('thread_key', $threadKey)
            ->first();

        if (! $conversation) {
            $conversation = Conversation::query()
                ->where(function ($query) use ($firstUserId, $secondUserId) {
                    $query->where('user_id_1', $firstUserId)
                        ->where('user_id_2', $secondUserId);
                })
                ->orWhere(function ($query) use ($firstUserId, $secondUserId) {
                    $query->where('user_id_1', $secondUserId)
                        ->where('user_id_2', $firstUserId);
                })
                ->orderByDesc('last_message_at')
                ->first();
        }

        if ($conversation) {
            $conversation->update([
                'user_id_1' => $firstUserId,
                'user_id_2' => $secondUserId,
                'thread_key' => $threadKey,
                'target_role' => 'seller',
                'last_message_at' => now(),
            ]);
        } else {
            $conversation = Conversation::firstOrCreate(
                ['thread_key' => $threadKey],
                [
                    'user_id_1' => $firstUserId,
                    'user_id_2' => $secondUserId,
                    'subject' => 'Order ' . $order->order_number,
                    'target_role' => 'seller',
                    'last_message_at' => now(),
                ],
            );
        }

        Inquiry::create([
            'conversation_id' => $conversation->id,
            'user_id' => $sender->id,
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
            'name' => $sender->name,
            'email' => $sender->email,
            'recipient_email' => $recipient->email,
            'subject' => 'Order ' . $order->order_number,
            'category' => 'order',
            'target_role' => 'seller',
            'priority' => 'normal',
            'message' => $message,
            'is_read' => false,
            'status' => 'pending',
            'thread_key' => $threadKey,
        ]);

        $conversation->update(['last_message_at' => now()]);
    }

    private function paymentLabel(Order $order): string
    {
        if ($order->payment_method === 'qrph') {
            return 'QR Ph (' . ucfirst((string) ($order->payment_status ?? 'pending')) . ')';
        }

        return 'Cash on delivery';
    }
}
