<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop old notification_reads table if exists
        Schema::dropIfExists('notification_reads');

        // Enhance notifications table with comprehensive fields
        if (!Schema::hasColumn('notifications', 'actor_id')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->unsignedBigInteger('actor_id')->nullable()->after('type');
                $table->string('actor_name')->nullable()->after('actor_id');
                $table->string('actor_email')->nullable()->after('actor_name');
                $table->string('action')->nullable()->after('actor_email'); // created, updated, deleted
                $table->string('module')->nullable()->after('action'); // Invoice, Income, Expense, Payroll, Inventory
                $table->unsignedBigInteger('record_id')->nullable()->after('module');
                $table->string('record_reference')->nullable()->after('record_id'); // INV-1042, TRX-4554
                $table->string('record_url')->nullable()->after('record_reference');
                $table->decimal('total_amount', 15, 2)->nullable()->after('record_url');
                $table->string('payment_method')->nullable()->after('total_amount');
                $table->string('customer_name')->nullable()->after('payment_method');
                $table->json('items')->nullable()->after('customer_name'); // Full line items
                $table->json('changes')->nullable()->after('items'); // Before/after for edits
                $table->json('snapshot')->nullable()->after('changes'); // Full record snapshot for deletes
                $table->boolean('is_deleted')->default(false)->after('snapshot');
                $table->softDeletes(); // Global soft delete
                
                // Foreign key
                $table->foreign('actor_id')->references('id')->on('users')->onDelete('set null');
            });
        }

        // Create user-specific notification interactions table (read + soft delete per user)
        Schema::create('notification_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('deleted_at')->nullable(); // Per-user soft delete
            $table->timestamps();

            $table->unique(['notification_id', 'user_id']);
            $table->index(['user_id', 'read_at']);
            $table->index(['user_id', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_user');
        
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropForeign(['actor_id']);
            $table->dropColumn([
                'actor_id', 'actor_name', 'actor_email', 'action', 'module',
                'record_id', 'record_reference', 'record_url', 'total_amount',
                'payment_method', 'customer_name', 'items', 'changes', 'snapshot',
                'is_deleted', 'deleted_at'
            ]);
        });
    }
};
