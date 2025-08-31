<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('invoices', function (Blueprint $table) {
            // إضافة حالات جديدة
            $table->enum('status', ['draft', 'sent', 'paid', 'partial', 'overdue', 'void', 'cancelled'])
                  ->default('draft')->change();
            
            // تتبع الإرسال والإلغاء
            $table->timestamp('sent_at')->nullable()->after('status');
            $table->timestamp('voided_at')->nullable()->after('sent_at');
            $table->text('void_reason')->nullable()->after('voided_at');
            
            // مرجع الفاتورة الأصلية للـ credit notes
            $table->foreignId('original_invoice_id')->nullable()->constrained('invoices')->after('customer_id');
            $table->enum('type', ['invoice', 'credit_note', 'debit_note'])->default('invoice')->after('invoice_number');
        });
    }

    public function down()
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['sent_at', 'voided_at', 'void_reason', 'original_invoice_id', 'type']);
            $table->enum('status', ['paid', 'unpaid', 'partial', 'overdue'])->default('unpaid')->change();
        });
    }
};
