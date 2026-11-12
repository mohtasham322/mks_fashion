<?php

namespace App\Services\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderStatusChanged;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Staff changes to an order (api.js orders.setStatus / setPayment / addNote).
 * Production and payment are separate tracks; neither touches artwork approval.
 */
class OrderWorkflow
{
    public function setStatus(Order $order, OrderStatus $status, ?string $note, User $staff, bool $notify = true): Order
    {
        if ($order->status === $status) {
            return $order;
        }
        $from = $order->status;
        DB::transaction(function () use ($order, $status, $note, $staff) {
            $order->update(['status' => $status]);
            $order->recordStatus($status, $note ?: null, $staff);
        });
        if ($notify) {
            OrderStatusChanged::dispatch($order, $from, $status);
        }

        return $order;
    }

    public function setPayment(Order $order, PaymentStatus $status, User $staff): Order
    {
        if ($order->payment_status === $status) {
            return $order;
        }
        DB::transaction(function () use ($order, $status, $staff) {
            $order->update(['payment_status' => $status]);
            // History rows track production status; the note records the payment change.
            $order->recordStatus($order->status, 'Payment status set to “'.$status->label().'”.', $staff);
        });

        return $order;
    }

    public function addNote(Order $order, string $text, User $staff): void
    {
        $order->addInternalNote(trim($text), $staff);
    }
}
