<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\DiningTable;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The business rules of a sale (order). Controllers only call these methods.
 *
 * Life cycle: pending → preparing → ready → completed   (or cancelled)
 */
class SaleService
{
    /** Statuses that are allowed to follow each status. */
    private const NEXT = [
        Sale::PENDING => [Sale::PREPARING, Sale::READY, Sale::COMPLETED],
        Sale::PREPARING => [Sale::READY, Sale::COMPLETED],
        Sale::READY => [Sale::COMPLETED],
        Sale::COMPLETED => [],
        Sale::CANCELLED => [],
    ];

    public function __construct(
        private PaymentService $payments,
        private InventoryService $inventory,
        private ModifierService $modifiers,
        private CurrencyService $currency,
    ) {
    }

    /**
     * Checkout from the POS. Everything happens in ONE transaction: if any step
     * fails (bad table, payment too large, not enough stock...) nothing is saved.
     *
     * $data: order_type, dining_table_id, items[{product_id, quantity}],
     *        discount_type (amount|percent), discount_value, notes,
     *        payments[{payment_method_id, amount, amount_received, reference}],
     *        complete (bool: complete right away when fully paid)
     */
    public function create(array $data, User $user): Sale
    {
        $sale = DB::transaction(function () use ($data, $user) {
            $tableId = $this->checkTable($data);

            // Copy the CURRENT price of every product (plus its options) into the sale lines.
            $products = Product::whereIn('id', collect($data['items'])->pluck('product_id'))->get()->keyBy('id');
            $lines = [];
            $lineOptions = [];
            $subtotal = 0.0;
            foreach ($data['items'] as $item) {
                $product = $products[$item['product_id']] ?? null;
                if (! $product || ! $product->is_available) {
                    throw new BusinessRuleException(($product->name ?? 'A product').' is not available.');
                }
                $mods = $this->modifiers->resolve($product, $item['option_ids'] ?? []);
                $qty = (int) $item['quantity'];
                $unitPrice = round((float) $product->price + $mods['adjustment'], 2);
                if ($unitPrice < 0) {
                    throw new BusinessRuleException("The options make {$product->name} cost less than zero.");
                }
                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal += $lineTotal;
                $lines[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $qty,
                    'base_price' => $product->price,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                    'options_summary' => $mods['summary'],
                ];
                $lineOptions[] = $mods['options'];
            }
            $subtotal = round($subtotal, 2);
            $discount = $this->discountAmount($subtotal, $data['discount_type'] ?? 'amount', (float) ($data['discount_value'] ?? 0));

            $sale = Sale::create([
                'invoice_number' => 'TMP-'.uniqid(),
                'user_id' => $user->id,
                'order_type' => $data['order_type'],
                'dining_table_id' => $tableId,
                'status' => Sale::PENDING,
                'payment_status' => 'unpaid',
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'total_amount' => round($subtotal - $discount, 2),
                'notes' => $data['notes'] ?? null,
                'exchange_rate' => $this->currency->rate(),   // today's riel rate, kept with the sale
            ]);
            // Invoice number based on the id, e.g. INV-20261122-000015
            $sale->update(['invoice_number' => 'INV-'.now()->format('Ymd').'-'.str_pad($sale->id, 6, '0', STR_PAD_LEFT)]);
            foreach ($sale->details()->createMany($lines) as $i => $detail) {
                $this->modifiers->attach($detail, $lineOptions[$i]);
            }

            if ($tableId) {
                DiningTable::whereKey($tableId)->update(['status' => DiningTable::OCCUPIED]);
            }

            foreach ($data['payments'] ?? [] as $payment) {
                $this->payments->record($sale, $payment, $user);
            }

            if (! empty($data['complete'])) {
                $this->complete($sale->fresh(), $user);
            }

            return $sale;
        });

        return $this->load($sale->fresh());
    }

    /** Move the order forward (pending → preparing → ready → completed). */
    public function changeStatus(Sale $sale, string $status, User $user): Sale
    {
        if ($status === Sale::CANCELLED) {
            throw new BusinessRuleException('Use the cancel action to cancel a sale.');
        }
        if (! in_array($status, self::NEXT[$sale->status], true)) {
            throw new BusinessRuleException("A {$sale->status} sale cannot be changed to {$status}.");
        }

        if ($status === Sale::COMPLETED) {
            return $this->complete($sale, $user);
        }

        $sale->update(['status' => $status]);

        return $this->load($sale);
    }

    /**
     * Complete a sale: must be fully paid; stock is deducted and COGS saved,
     * all inside one transaction.
     */
    public function complete(Sale $sale, User $user): Sale
    {
        DB::transaction(function () use ($sale, $user) {
            $sale = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($sale->isFinal()) {
                throw new BusinessRuleException("This sale is already {$sale->status}.");
            }
            if ($sale->balanceDue() > 0) {
                throw new BusinessRuleException(sprintf('This sale is not fully paid. Balance due: $%.2f', $sale->balanceDue()));
            }

            $cost = $this->inventory->consumeForSale($sale, $user->id);

            $sale->update([
                'status' => Sale::COMPLETED,
                'completed_at' => now(),
                'total_cost' => $cost,
            ]);

            $this->releaseTable($sale);
        });

        return $this->load($sale->fresh());
    }

    /**
     * Cancel a sale. Payments are voided (refunded). If it was already
     * completed, its stock is put back, so cancelled sales never keep stock deducted.
     */
    public function cancel(Sale $sale, ?string $reason, User $user): Sale
    {
        DB::transaction(function () use ($sale, $reason, $user) {
            $sale = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($sale->status === Sale::CANCELLED) {
                throw new BusinessRuleException('This sale is already cancelled.');
            }

            $wasCompleted = $sale->status === Sale::COMPLETED;
            if ($wasCompleted) {
                $this->inventory->reverseSale($sale, $user->id);
            }

            $this->payments->voidAll($sale);

            $sale->update([
                'status' => Sale::CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => $user->id,
                'cancel_reason' => $reason,
            ]);

            $this->releaseTable($sale);
            AuditLogger::log('cancelled', $sale, ['status' => $wasCompleted ? 'completed' : 'open'],
                ['status' => 'cancelled', 'reason' => $reason]);
        });

        return $this->load($sale->fresh());
    }

    public function load(Sale $sale): Sale
    {
        return $sale->load(['details.modifiers', 'payments.paymentMethod', 'diningTable', 'user', 'cancelledBy']);
    }

    /** Dine-in needs a free, active table. Takeaway never has a table. */
    private function checkTable(array $data): ?int
    {
        if ($data['order_type'] === Sale::TAKEAWAY) {
            return null;
        }

        if (empty($data['dining_table_id'])) {
            throw new BusinessRuleException('Please choose a table for a dine-in order.',
                ['dining_table_id' => ['A dining table is required for dine-in orders.']]);
        }

        $table = DiningTable::whereKey($data['dining_table_id'])->lockForUpdate()->first();
        if (! $table || ! $table->is_active) {
            throw new BusinessRuleException('This table does not exist or is inactive.');
        }
        if ($table->status === DiningTable::OCCUPIED) {
            throw new BusinessRuleException("Table {$table->table_number} is occupied.",
                ['dining_table_id' => ['This table is occupied.']]);
        }

        return $table->id;
    }

    private function discountAmount(float $subtotal, string $type, float $value): float
    {
        if ($value < 0) {
            throw new BusinessRuleException('Discount cannot be negative.');
        }
        $amount = $type === 'percent' ? round($subtotal * min($value, 100) / 100, 2) : round($value, 2);
        if ($amount > $subtotal) {
            throw new BusinessRuleException('Discount cannot be more than the subtotal.');
        }

        return $amount;
    }

    /** Free the table if no other open order is using it. */
    private function releaseTable(Sale $sale): void
    {
        if (! $sale->dining_table_id) {
            return;
        }
        $stillOpen = Sale::where('dining_table_id', $sale->dining_table_id)
            ->where('id', '!=', $sale->id)
            ->whereNotIn('status', [Sale::COMPLETED, Sale::CANCELLED])
            ->exists();
        if (! $stillOpen) {
            DiningTable::whereKey($sale->dining_table_id)->update(['status' => DiningTable::AVAILABLE]);
        }
    }
}
