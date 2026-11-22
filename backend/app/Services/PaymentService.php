<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Records payments for a sale. No real bank or QR gateway is connected: the
 * cashier confirms the money was received and can type the transaction reference.
 */
class PaymentService
{
    /**
     * $data: payment_method_id, amount, amount_received (cash), reference, status (success|failed)
     */
    public function record(Sale $sale, array $data, User $user): Payment
    {
        return DB::transaction(function () use ($sale, $data, $user) {
            // Lock the sale so two payments cannot be recorded at the same time.
            $sale = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($sale->status === Sale::CANCELLED) {
                throw new BusinessRuleException('This sale is cancelled and cannot take payments.');
            }

            $method = PaymentMethod::where('is_active', true)->find($data['payment_method_id']);
            if (! $method) {
                throw new BusinessRuleException('This payment method is not available.');
            }

            $amount = round((float) $data['amount'], 2);
            $status = $data['status'] ?? Payment::SUCCESS;
            $balance = $sale->balanceDue();

            if ($status === Payment::SUCCESS) {
                if ($balance <= 0) {
                    throw new BusinessRuleException('This sale is already fully paid.');
                }
                if ($amount > $balance) {
                    throw new BusinessRuleException(sprintf(
                        'Payment of $%.2f is more than the balance due of $%.2f.', $amount, $balance
                    ), ['amount' => ['The amount cannot be more than the balance due.']]);
                }
            }

            // Cash: the customer may hand over more than the amount; we give change.
            $received = null;
            $change = 0;
            if ($method->code === PaymentMethod::CASH) {
                $received = round((float) ($data['amount_received'] ?? $amount), 2);
                if ($received < $amount) {
                    throw new BusinessRuleException('Cash received is less than the payment amount.',
                        ['amount_received' => ['Cash received must be at least the payment amount.']]);
                }
                $change = round($received - $amount, 2);
            }

            $payment = $sale->payments()->create([
                'payment_method_id' => $method->id,
                'user_id' => $user->id,
                'amount' => $amount,
                'amount_received' => $received,
                'change_amount' => $change,
                'status' => $status,
                'reference' => $data['reference'] ?? null,
                'paid_at' => now(),
            ]);

            $this->refreshPaymentStatus($sale);

            return $payment->load('paymentMethod');
        });
    }

    /**
     * unpaid / partial / paid — "paid" only when successful payments equal the total.
     */
    public function refreshPaymentStatus(Sale $sale): void
    {
        $paid = $sale->paidAmount();
        $total = round((float) $sale->total_amount, 2);

        $sale->payment_status = match (true) {
            $paid <= 0 && $total > 0 => 'unpaid',
            $paid + 0.001 >= $total => 'paid',
            default => 'partial',
        };
        $sale->save();
    }

    /** Void all payments of a cancelled sale (the money is returned to the customer). */
    public function voidAll(Sale $sale): void
    {
        $sale->payments()->where('status', Payment::SUCCESS)->update(['status' => Payment::VOID]);
        $this->refreshPaymentStatus($sale);
    }
}
