<?php

namespace App\Traits;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

trait LogsActivity
{
    /**
     * Boot the trait
     */
    protected static function bootLogsActivity()
    {
        // Log create events
        static::created(function ($model) {
            $model->logActivity('create', null, $model->getLoggableAttributes());
        });

        // Log update events
        static::updated(function ($model) {
            $oldValues = $model->getOriginal();
            $newValues = $model->getLoggableAttributes();
            
            // Filter out unchanged values
            $changes = [];
            foreach ($newValues as $key => $value) {
                if (isset($oldValues[$key]) && $oldValues[$key] != $value) {
                    $changes[$key] = $value;
                }
            }
            
            if (!empty($changes)) {
                $model->logActivity('update', $oldValues, $newValues);
            }
        });

        // Log delete events
        static::deleted(function ($model) {
            $model->logActivity('delete', $model->getLoggableAttributes(), null);
        });
    }

    /**
     * Log the activity
     */
    protected function logActivity(string $action, $oldValues, $newValues)
    {
        // Don't log if explicitly disabled
        if (property_exists($this, 'disableLogging') && $this->disableLogging) {
            return;
        }

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'model_type' => get_class($this),
            'model_id' => $this->id ?? null,
            'old_values' => $oldValues ? $this->filterSensitiveData($oldValues) : null,
            'new_values' => $newValues ? $this->filterSensitiveData($newValues) : null,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Get attributes to log
     */
    protected function getLoggableAttributes()
    {
        // If the model specifies which attributes to log, use those
        if (property_exists($this, 'loggableAttributes')) {
            return collect($this->attributesToArray())
                ->only($this->loggableAttributes)
                ->toArray();
        }

        // Otherwise, log all attributes except timestamps
        return collect($this->attributesToArray())
            ->except(['created_at', 'updated_at'])
            ->toArray();
    }

    /**
     * Filter out sensitive data from logging
     */
    protected function filterSensitiveData(array $data)
    {
        $sensitiveFields = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];
        
        // Add custom sensitive fields if defined
        if (property_exists($this, 'sensitiveAttributes')) {
            $sensitiveFields = array_merge($sensitiveFields, $this->sensitiveAttributes);
        }

        return collect($data)
            ->except($sensitiveFields)
            ->toArray();
    }
}
