<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $table->decimal('amount', 15, 2)->nullable();
            $table->boolean('use_invoice_amount')->default(false);
        });

        DB::table('testimonials')->update([
            'amount' => DB::table('transactions')->select('grand_total')
                ->whereColumn('transactions.id', 'testimonials.transaction_id'),
            'use_invoice_amount' => true,
        ]);
    }

    public function down(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $table->dropColumn(['amount', 'use_invoice_amount']);
        });
    }
};
