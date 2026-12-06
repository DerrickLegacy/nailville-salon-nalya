<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Support\Facades\Auth;

class SystemNotification
{
    /**
     * Dispatch a comprehensive notification with full audit trail
     */
    public static function dispatch(array $payload): Notification
    {
        // Enrich payload with actor info if not provided
        if (!isset($payload['actor_id']) && Auth::check()) {
            $actor = Auth::user();
            $payload['actor_id'] = $actor->id;
            $payload['actor_name'] = $actor->name;
            $payload['actor_email'] = $actor->email;
        }

        // Set defaults
        $payload['priority'] = $payload['priority'] ?? 'normal';
        $payload['category'] = $payload['category'] ?? 'system';
        $payload['is_read'] = false;

        return Notification::create($payload);
    }

    /**
     * Create notification for transaction created
     */
    public static function transactionCreated($transaction, string $type = 'Income'): Notification
    {
        $services = $transaction->services ?? collect();
        $employee = $transaction->employee;
        $initiator = $transaction->initiatedByUser ?? $transaction->recordedBy;

        $items = $services->map(function ($service) {
            return [
                'name' => $service->name,
                'quantity' => $service->pivot->quantity ?? 1,
                'rate' => $service->pivot->price_at_time ?? $service->price,
                'subtotal' => ($service->pivot->quantity ?? 1) * ($service->pivot->price_at_time ?? $service->price),
            ];
        })->toArray();

        return self::dispatch([
            'type' => $type,
            'action' => 'created',
            'module' => $type === 'Income' ? 'Income' : 'Expense',
            'record_id' => $transaction->id,
            'record_reference' => $transaction->receipt_id ?? "TRX-{$transaction->id}",
            'record_url' => route('transactions.records-details', $transaction->id),
            'total_amount' => $transaction->amount,
            'payment_method' => $transaction->payment_method ?? 'Cash',
            'customer_name' => $employee ? "{$employee->first_name} {$employee->last_name}" : ($initiator->name ?? 'N/A'),
            'items' => $items,
            'title' => "New {$type} Transaction Created",
            'message' => "A new {$type} transaction of UGX " . number_format($transaction->amount, 0) . " has been recorded with " . $services->count() . " service(s).",
            'priority' => $transaction->amount > 100000 ? 'high' : 'normal',
            'category' => 'transaction',
        ]);
    }

    /**
     * Create notification for transaction updated
     */
    public static function transactionUpdated($transaction, array $changes, string $type = 'Income'): Notification
    {
        $services = $transaction->services ?? collect();
        $employee = $transaction->employee;

        $items = $services->map(function ($service) {
            return [
                'name' => $service->name,
                'quantity' => $service->pivot->quantity ?? 1,
                'rate' => $service->pivot->price_at_time ?? $service->price,
                'subtotal' => ($service->pivot->quantity ?? 1) * ($service->pivot->price_at_time ?? $service->price),
            ];
        })->toArray();

        return self::dispatch([
            'type' => $type,
            'action' => 'updated',
            'module' => $type === 'Income' ? 'Income' : 'Expense',
            'record_id' => $transaction->id,
            'record_reference' => $transaction->receipt_id ?? "TRX-{$transaction->id}",
            'record_url' => route('transactions.records-details', $transaction->id),
            'total_amount' => $transaction->amount,
            'payment_method' => $transaction->payment_method ?? 'Cash',
            'customer_name' => $employee ? "{$employee->first_name} {$employee->last_name}" : 'N/A',
            'items' => $items,
            'changes' => $changes,
            'title' => "{$type} Transaction Updated",
            'message' => "Transaction {$transaction->receipt_id} has been modified.",
            'priority' => !empty($changes['amount']) ? 'high' : 'normal',
            'category' => 'transaction',
        ]);
    }

    /**
     * Create notification for transaction deleted
     */
    public static function transactionDeleted($transaction, string $type = 'Income'): Notification
    {
        $services = $transaction->services ?? collect();
        $employee = $transaction->employee;

        $items = $services->map(function ($service) {
            return [
                'name' => $service->name,
                'quantity' => $service->pivot->quantity ?? 1,
                'rate' => $service->pivot->price_at_time ?? $service->price,
                'subtotal' => ($service->pivot->quantity ?? 1) * ($service->pivot->price_at_time ?? $service->price),
            ];
        })->toArray();

        $snapshot = [
            'id' => $transaction->id,
            'receipt_id' => $transaction->receipt_id,
            'amount' => $transaction->amount,
            'date' => $transaction->date,
            'employee' => $employee ? "{$employee->first_name} {$employee->last_name}" : 'N/A',
            'payment_method' => $transaction->payment_method ?? 'Cash',
            'services' => $items,
        ];

        return self::dispatch([
            'type' => $type,
            'action' => 'deleted',
            'module' => $type === 'Income' ? 'Income' : 'Expense',
            'record_id' => $transaction->id,
            'record_reference' => $transaction->receipt_id ?? "TRX-{$transaction->id}",
            'record_url' => null, // No URL since deleted
            'total_amount' => $transaction->amount,
            'payment_method' => $transaction->payment_method ?? 'Cash',
            'customer_name' => $employee ? "{$employee->first_name} {$employee->last_name}" : 'N/A',
            'items' => $items,
            'snapshot' => $snapshot,
            'is_deleted' => true,
            'title' => "{$type} Transaction Deleted",
            'message' => "Transaction {$transaction->receipt_id} (UGX " . number_format($transaction->amount, 0) . ") has been permanently deleted.",
            'priority' => 'high',
            'category' => 'transaction',
        ]);
    }

    /**
     * Create notification for invoice created (extend as needed)
     */
    public static function invoiceCreated($invoice): Notification
    {
        // Implement similar to transactionCreated
        return self::dispatch([
            'type' => 'Invoice',
            'action' => 'created',
            'module' => 'Invoice',
            'record_id' => $invoice->id,
            'record_reference' => $invoice->invoice_number ?? "INV-{$invoice->id}",
            'record_url' => route('invoices.show', $invoice->id),
            'total_amount' => $invoice->total_amount,
            'customer_name' => $invoice->customer_name ?? 'N/A',
            'title' => "New Invoice Created",
            'message' => "Invoice {$invoice->invoice_number} for UGX " . number_format($invoice->total_amount, 0) . " has been created.",
            'category' => 'invoice',
        ]);
    }

    // Add more methods for Payroll, Inventory, User management, etc.
}
