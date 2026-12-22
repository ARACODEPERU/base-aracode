<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('treasury_transfers')) {
            return;
        }

        Schema::table('treasury_transfers', function (Blueprint $table) {
            if (! Schema::hasColumn('treasury_transfers', 'arrival_mode')) {
                $table->string('arrival_mode', 20)->default('immediate');
            }
            if (! Schema::hasColumn('treasury_transfers', 'arrival_date')) {
                $table->date('arrival_date')->nullable();
            }
            if (! Schema::hasColumn('treasury_transfers', 'arrival_business_days')) {
                $table->unsignedSmallInteger('arrival_business_days')->default(0);
            }
            if (! Schema::hasColumn('treasury_transfers', 'arrival_status')) {
                $table->string('arrival_status', 20)->default('received');
            }
            if (! Schema::hasColumn('treasury_transfers', 'destination_arrived_at')) {
                $table->timestamp('destination_arrived_at')->nullable();
            }
            if (! Schema::hasColumn('treasury_transfers', 'arrival_error')) {
                $table->text('arrival_error')->nullable();
            }
        });

        Schema::table('treasury_transfers', function (Blueprint $table) {
            $table->index(['arrival_status', 'arrival_date'], 'treasury_transfers_arrival_status_date_index');
        });

        \Illuminate\Support\Facades\DB::table('treasury_transfers')
            ->whereNull('arrival_date')
            ->update([
                'arrival_mode' => 'immediate',
                'arrival_status' => 'received',
                'arrival_date' => \Illuminate\Support\Facades\DB::raw('transfer_date'),
            ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('treasury_transfers')) {
            return;
        }

        Schema::table('treasury_transfers', function (Blueprint $table) {
            $table->dropIndex('treasury_transfers_arrival_status_date_index');
            $table->dropColumn([
                'arrival_mode',
                'arrival_date',
                'arrival_business_days',
                'arrival_status',
                'destination_arrived_at',
                'arrival_error',
            ]);
        });
    }
};
