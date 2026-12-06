<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class Transaction extends Model
{
    use LogsActivity;

    // If your table is 'transactions', you don't need to specify $table
    // $table = 'transactions';

    protected $fillable = [
        'employee_id',
        'initiated_by_user_id',
        'recorded_by',
        'transaction_id',
        'receipt_id',
        'customer_name',
        'amount',
        'transaction_type',
        'payment_method',
        'service_description',
        'notes',
        'date',
        'created_at',
        'updated_at'
    ];
    public $timestamps = true;
    
    // Prevent created_at from being updated when editing
    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';

    protected $casts = [
        'date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'amount' => 'decimal:2',
    ];

    // Relationship to Employee
    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'employee_id');
    }

    // Relationship to User who recorded the transaction
    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by', 'id');
    }

    // Relationship to User who initiated the transaction (manager)
    public function initiatedByUser()
    {
        return $this->belongsTo(User::class, 'initiated_by_user_id', 'id');
    }

    // Relationship to Service (if applicable)
    public function service()
    {
        return $this->belongsTo(Service::class, 'service_description', 'id');
    }

    /**
     * Get all services for this transaction (many-to-many)
     */
    public function services()
    {
        return $this->belongsToMany(
            Service::class,
            'transaction_services',
            'transaction_id',
            'service_id'
        )->withPivot('quantity', 'price_at_time', 'created_at');
    }

    /**
     * Get services as comma-separated string
     */
    public function getServicesDisplayAttribute()
    {
        if ($this->services->isNotEmpty()) {
            return $this->services->pluck('name')->join(', ');
        }
        
        // Fallback to old single service
        if ($this->service) {
            return $this->service->name;
        }
        
        return $this->service_description ?? 'N/A';
    }

    /**
     * Get total from services
     */
    public function getCalculatedTotalAttribute()
    {
        return $this->services->sum(function ($service) {
            return $service->pivot->price_at_time * $service->pivot->quantity;
        });
    }
}
