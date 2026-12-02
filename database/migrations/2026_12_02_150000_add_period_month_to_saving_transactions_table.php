<?php

use App\Models\LoanInstallment;
use App\Models\Payroll;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('saving_transactions') && !Schema::hasColumn('saving_transactions', 'period_month')) {
            Schema::table('saving_transactions', function (Blueprint $table) {
                $table->string('period_month', 7)->nullable()->after('status')->index();
            });
        }

        // Backfill period_month for existing payroll-linked transactions
        if (Schema::hasTable('saving_transactions') && Schema::hasColumn('saving_transactions', 'period_month')) {
            $payrollPeriods = Schema::hasTable('payrolls')
                ? Payroll::pluck('period_month', 'id')->toArray()
                : [];

            $installmentPeriods = [];
            if (Schema::hasTable('loan_installments') && Schema::hasTable('payrolls')) {
                $installmentPeriods = DB::table('loan_installments')
                    ->join('payrolls', 'payrolls.id', '=', 'loan_installments.payroll_id')
                    ->pluck('payrolls.period_month', 'loan_installments.id')
                    ->toArray();
            }

            DB::table('saving_transactions')
                ->whereNull('period_month')
                ->orderBy('id')
                ->chunkById(500, function ($rows) use ($payrollPeriods, $installmentPeriods) {
                    foreach ($rows as $row) {
                        $resolvedPeriod = null;

                        if ($row->reference_type === 'payroll' && $row->reference_id && isset($payrollPeriods[$row->reference_id])) {
                            $resolvedPeriod = $payrollPeriods[$row->reference_id];
                        } elseif (in_array($row->reference_type, ['loan_installment', 'loan_installment_pool'], true) && $row->reference_id && isset($installmentPeriods[$row->reference_id])) {
                            $resolvedPeriod = $installmentPeriods[$row->reference_id];
                        } elseif (!empty($row->description) && preg_match('/(?:Payroll|Periode)\s+(\d{4}-\d{2})/i', $row->description, $matches)) {
                            $resolvedPeriod = $matches[1];
                        }

                        if ($resolvedPeriod) {
                            DB::table('saving_transactions')
                                ->where('id', $row->id)
                                ->update(['period_month' => $resolvedPeriod]);
                        }
                    }
                });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('saving_transactions') && Schema::hasColumn('saving_transactions', 'period_month')) {
            Schema::table('saving_transactions', function (Blueprint $table) {
                $table->dropIndex(['period_month']);
                $table->dropColumn('period_month');
            });
        }
    }
};
