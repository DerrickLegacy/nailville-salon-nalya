<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add new columns to notifications table
        Schema::table('notifications', function (Blueprint $table) {
            $table->string('action_type')->nullable()->after('type'); // created, updated, deleted
            $table->string('resource_type')->nullable()->after('action_type'); // transaction, employee, user, etc
            $table->unsignedBigInteger('resource_id')->nullable()->after('resource_type');
            $table->unsignedBigInteger('actor_id')->nullable()->after('resource_id'); // User who performed the action
            $table->decimal('amount', 15, 2)->nullable()->after('actor_id');
            $table->string('receipt_id')->nullable()->after('amount');
            $table->json('details')->nullable()->after('data'); // Store detailed information
            $table->softDeletes(); // For soft delete support
        });

        // Create notification_reads table for tracking who read each notification
        Schema::create('notification_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->timestamp('read_at');
            $table->timestamps();

            $table->unique(['notification_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_reads');
        
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropColumn([
                'action_type',
                'resource_type',
                'resource_id',
                'actor_id',
                'amount',
                'receipt_id',
                'details',
                'deleted_at'
            ]);
        });
    }
};
