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
    public function __construct(private CurrencyService $currency)
    {
    }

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

            $status = $data['status'] ?? Payment::SUCCESS;
            $balance = $sale->balanceDue();
            $currency = $data['currency'] ?? 'USD';
            $rate = (float) ($sale->exchange_rate ?: $this->currency->rate());
            $isCash = $method->code === PaymentMethod::CASH;

            if ($status === Payment::SUCCESS && $balance <= 0) {
                throw new BusinessRuleException('This sale is already fully paid.');
            }

            $values = $currency === 'KHR'
                ? $this->rielPayment($data, $balance, $rate, $isCash, $status)
                : $this->dollarPayment($data, $balance, $isCash, $status);

            $payment = $sale->payments()->create($values + [
                'payment_method_id' => $method->id,
                'user_id' => $user->id,
                'currency' => $currency,
                'exchange_rate' => $rate,
                'status' => $status,
                'reference' => $data['reference'] ?? null,
                'paid_at' => now(),
            ]);

            $this->refreshPaymentStatus($sale);

            return $payment->load('paymentMethod');
        });
    }

    /** Payment in dollars. amount / amount_received are in USD. */
    private function dollarPayment(array $data, float $balance, bool $isCash, string $status): array
    {
        $amount = round((float) $data['amount'], 2);
        if ($status === Payment::SUCCESS && $amount > $balance) {
            throw new BusinessRuleException(sprintf('Payment of $%.2f is more than the balance due of $%.2f.', $amount, $balance),
                ['amount' => ['The amount cannot be more than the balance due.']]);
        }

        // Cash: the customer may hand over more than the amount; we give change.
        $received = null;
        $change = 0;
        if ($isCash) {
            $received = round((float) ($data['amount_received'] ?? $amount), 2);
            if ($received < $amount) {
                throw new BusinessRuleException('Cash received is less than the payment amount.',
                    ['amount_received' => ['Cash received must be at least the payment amount.']]);
            }
            $change = round($received - $amount, 2);
        }

        return ['amount' => $amount, 'amount_received' => $received, 'change_amount' => $change];
    }

    /**
     * Payment in riel. amount / amount_received are in KHR.
     * The bill in riel is rounded to the nearest 100 (e.g. $5.50 = 22,600 ៛),
     * so paying that rounded amount settles the dollar balance exactly.
     */
    private function rielPayment(array $data, float $balance, float $rate, bool $isCash, string $status): array
    {
        $amountKhr = (int) round((float) $data['amount']);
        $balanceKhr = $this->currency->toKhr($balance, $rate);

        if ($status === Payment::SUCCESS && $amountKhr > $balanceKhr) {
            throw new BusinessRuleException(sprintf('Payment of %s riel is more than the balance due of %s riel.',
                number_format($amountKhr), number_format($balanceKhr)), ['amount' => ['The amount cannot be more than the balance due.']]);
        }

        // Paying the whole rounded riel balance clears the bill; otherwise convert.
        $usd = $amountKhr >= $balanceKhr ? $balance : min($balance, $this->currency->toUsd($amountKhr, $rate));
        if ($usd <= 0) {
            throw new BusinessRuleException('The riel amount is too small.');
        }

        $receivedKhr = null;
        $changeKhr = null;
        $changeUsd = 0;
        if ($isCash) {
            $receivedKhr = (int) round((float) ($data['amount_received'] ?? $amountKhr));
            if ($receivedKhr < $amountKhr) {
                throw new BusinessRuleException('Cash received is less than the payment amount.',
                    ['amount_received' => ['Cash received must be at least the payment amount.']]);
            }
            $changeKhr = $receivedKhr - $amountKhr;
            $changeUsd = $this->currency->toUsd($changeKhr, $rate);
        }

        return [
            'amount' => $usd,
            'amount_received' => $isCash ? round($usd + $changeUsd, 2) : null,
            'change_amount' => $changeUsd,
            'amount_khr' => $amountKhr,
            'received_khr' => $receivedKhr,
            'change_khr' => $changeKhr,
        ];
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
