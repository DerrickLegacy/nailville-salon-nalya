<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionService extends Model
{
    const UPDATED_AT = null; // Only created_at, no updates

    protected $fillable = [
        'transaction_id',
        'service_id',
        'quantity',
        'price_at_time',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'price_at_time' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    /**
     * Get the transaction
     */
    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    /**
     * Get the service
     */
    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}
