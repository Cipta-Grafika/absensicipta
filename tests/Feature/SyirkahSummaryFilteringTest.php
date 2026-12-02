<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Saving;
use App\Models\Division;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Payroll;
use App\Models\SavingTransaction;
use App\Models\SavingWithdrawal;
use Livewire\Livewire;
use App\Livewire\Payroll\SavingTransactionComponent;

class SyirkahSummaryFilteringTest extends TestCase
{
    use RefreshDatabase;

    public function test_card_summary_adapts_to_filtering_on_transactions_tab(): void
    {
        $syirkahUser = User::factory()->create(['group' => 'syirkah']);
        $div1 = Division::create(['name' => 'Divisi Percetakan']);
        $div2 = Division::create(['name' => 'Divisi Kantor']);

        $emp1 = User::factory()->create(['group' => 'user', 'division_id' => $div1->id]);
        $emp2 = User::factory()->create(['group' => 'user', 'division_id' => $div2->id]);

        $saving = Saving::create([
            'savings_name' => 'Program Syirkah Pokok',
            'mandatory_savings' => 50000,
            'secondary_savings' => 20000,
        ]);

        // Transactions in August 2026 (Deposit) for emp1 (Div 1)
        SavingTransaction::create([
            'user_id' => $emp1->id,
            'savings_id' => $saving->id,
            'transaction_type' => 'deposit',
            'mandatory_amount' => 50000,
            'secondary_amount' => 25000,
            'status' => 'approved',
            'created_at' => '2026-08-15 10:00:00',
        ]);

        // Transactions in August 2026 (Deposit) for emp2 (Div 2)
        SavingTransaction::create([
            'user_id' => $emp2->id,
            'savings_id' => $saving->id,
            'transaction_type' => 'deposit',
            'mandatory_amount' => 100000,
            'secondary_amount' => 50000,
            'status' => 'approved',
            'created_at' => '2026-08-20 10:00:00',
        ]);

        // Transactions in July 2026 (Deposit) for emp1
        SavingTransaction::create([
            'user_id' => $emp1->id,
            'savings_id' => $saving->id,
            'transaction_type' => 'deposit',
            'mandatory_amount' => 500000,
            'secondary_amount' => 250000,
            'status' => 'approved',
            'created_at' => '2026-07-10 10:00:00',
        ]);

        // Transactions in August 2026 (Withdrawal) for emp1
        SavingTransaction::create([
            'user_id' => $emp1->id,
            'savings_id' => $saving->id,
            'transaction_type' => 'withdrawal',
            'mandatory_amount' => 0,
            'secondary_amount' => 10000,
            'status' => 'approved',
            'created_at' => '2026-08-25 10:00:00',
        ]);

        $this->actingAs($syirkahUser);

        // 1. Filter: activeTab=transactions, month=2026-08, type=deposit (All divisions)
        Livewire::test(SavingTransactionComponent::class)
            ->set('activeTab', 'transactions')
            ->set('month', '2026-08')
            ->set('type', 'deposit')
            ->assertViewHas('totalWajib', 150000)
            ->assertViewHas('totalSukarela', 75000)
            ->assertViewHas('totalMutasiAmount', 225000)
            ->assertViewHas('filteredTransactionsCount', 2)
            ->assertSee('Rp 150.000')
            ->assertSee('Rp 75.000')
            ->assertSee('Rp 225.000');

        // 2. Filter: activeTab=transactions, month=2026-08, type=deposit, division=div1
        Livewire::test(SavingTransactionComponent::class)
            ->set('activeTab', 'transactions')
            ->set('month', '2026-08')
            ->set('type', 'deposit')
            ->set('division', $div1->id)
            ->assertViewHas('totalWajib', 50000)
            ->assertViewHas('totalSukarela', 25000)
            ->assertViewHas('totalMutasiAmount', 75000)
            ->assertViewHas('filteredTransactionsCount', 1)
            ->assertSee('Rp 50.000')
            ->assertSee('Rp 25.000')
            ->assertSee('Rp 75.000');

        // 3. Test resetFilters clears all filters
        Livewire::test(SavingTransactionComponent::class)
            ->set('activeTab', 'transactions')
            ->set('month', '2026-08')
            ->set('type', 'deposit')
            ->set('division', $div1->id)
            ->set('statusFilter', 'approved')
            ->set('search', 'Test')
            ->call('resetFilters')
            ->assertSet('month', '')
            ->assertSet('type', '')
            ->assertSet('division', '')
            ->assertSet('statusFilter', '')
            ->assertSet('search', '')
            ->assertSet('withdrawalMonth', '')
            ->assertSet('withdrawalStatusFilter', '')
            ->assertSet('withdrawalDivision', '')
            ->assertSet('withdrawalSearch', '');

        // 4. Test exportExcel triggers download
        $component = Livewire::test(SavingTransactionComponent::class)
            ->set('month', '2026-08')
            ->set('division', $div1->id)
            ->call('exportExcel');

        $component->assertFileDownloaded();
    }

    public function test_fintech_mom_ending_balance_and_inflow_outflow_percentages(): void
    {
        $ownerUser = User::factory()->create(['group' => 'owner']);
        $div = Division::create(['name' => 'Divisi Digital']);
        $emp = User::factory()->create(['group' => 'user', 'division_id' => $div->id]);

        $saving = Saving::create([
            'savings_name' => 'Program Syirkah Pokok',
            'mandatory_savings' => 50000,
            'secondary_savings' => 50000,
        ]);

        // July 2026: Deposit +500.000 Wajib, +200.000 Sukarela -> Ending Balance = 700.000
        SavingTransaction::create([
            'user_id' => $emp->id,
            'savings_id' => $saving->id,
            'transaction_type' => 'deposit',
            'mandatory_amount' => 500000,
            'secondary_amount' => 200000,
            'status' => 'approved',
            'created_at' => '2026-07-10 10:00:00',
        ]);

        // August 2026: Deposit +100.000 Wajib, +50.000 Sukarela
        // Withdrawal -150.000 Sukarela -> Net August: Wajib +100.000 (UP +20%), Sukarela -100.000 (DOWN -50%), Total: 700.000 (FLAT 0%)
        SavingTransaction::create([
            'user_id' => $emp->id,
            'savings_id' => $saving->id,
            'transaction_type' => 'deposit',
            'mandatory_amount' => 100000,
            'secondary_amount' => 50000,
            'status' => 'approved',
            'created_at' => '2026-08-12 10:00:00',
        ]);

        SavingTransaction::create([
            'user_id' => $emp->id,
            'savings_id' => $saving->id,
            'transaction_type' => 'withdrawal',
            'mandatory_amount' => 0,
            'secondary_amount' => 150000,
            'status' => 'approved',
            'created_at' => '2026-08-20 10:00:00',
        ]);

        $this->actingAs($ownerUser);

        // Check August 2026 Balance Mode vs July 2026
        Livewire::test(SavingTransactionComponent::class)
            ->set('activeTab', 'transactions')
            ->set('month', '2026-08')
            ->assertViewHas('isBalanceMode', true)
            ->assertViewHas('totalWajib', 600000.0)
            ->assertViewHas('totalSukarela', 100000.0)
            ->assertViewHas('totalMutasiAmount', 700000.0)
            ->assertViewHas('wajibMom', fn($mom) => $mom['is_up'] === true && (float) $mom['diff'] === 100000.0 && $mom['percent_text'] === '+20,0%')
            ->assertViewHas('sukarelaMom', fn($mom) => $mom['is_down'] === true && (float) $mom['diff'] === -100000.0 && $mom['percent_text'] === '-50,0%')
            ->assertViewHas('totalSaldoMom', fn($mom) => $mom['direction'] === 'flat' && (float) $mom['diff'] === 0.0 && $mom['percent_text'] === '0%')
            ->assertViewHas('wajibInflowMom', fn($mom) => $mom['is_down'] === true && $mom['percent_text'] === '-80,0%')
            ->assertViewHas('sukarelaOutflowMom', fn($mom) => $mom['is_up'] === true && $mom['percent_text'] === '+100%')
            ->assertViewHas('netFlowMom', fn($mom) => $mom['is_down'] === true && $mom['percent_text'] === '-100,0%')
            ->assertSee('Saldo Wajib')
            ->assertSee('Saldo SSR')
            ->assertSee('Saldo Total')
            ->assertSee('Pinjaman Syirkah')
            ->assertSee('Setoran Wajib')
            ->assertSee('Setoran Sukarela')
            ->assertSee('Ditarik')
            ->assertSee('Masuk Terbayar')
            ->assertSee('Pinjaman Keluar')
            ->assertDontSee('Monitoring Rekening Bank');
    }

    public function test_payroll_cutoff_assigns_next_month_processed_transactions_to_payroll_period_and_tracks_syirkah_loans(): void
    {
        $ownerUser = User::factory()->create(['group' => 'owner']);
        $div = Division::create(['name' => 'Cipta Corp']);
        $emp = User::factory()->create(['group' => 'user', 'division_id' => $div->id]);

        $saving = Saving::create([
            'savings_name' => 'Program Syirkah Pokok',
            'mandatory_savings' => 50000,
            'secondary_savings' => 50000,
        ]);

        // Loan disbursed in October 2026 from Kas Talangan Syirkah SSR: Rp 10.000.000
        $disbTx = SavingTransaction::create([
            'user_id' => $emp->id,
            'savings_id' => $saving->id,
            'transaction_type' => 'withdrawal',
            'mandatory_amount' => 0,
            'secondary_amount' => 10000000,
            'status' => 'approved',
            'period_month' => '2026-10',
            'reference_type' => 'loan_disbursement_pool',
            'description' => 'Pencairan Pinjaman (Kas Talangan Syirkah Sukarela): Trip Singapore 2026',
            'created_at' => '2026-10-15 10:00:00',
        ]);

        $loan = Loan::create([
            'user_id' => $emp->id,
            'loan_amount' => 10000000,
            'tenor_months' => 5,
            'installment_amount' => 2000000,
            'remaining_balance' => 8000000,
            'payment_source' => 'payroll',
            'disbursement_source' => 'syirkah_pool_secondary',
            'syirkah_destination' => 'syirkah_pool_secondary',
            'saving_transaction_id' => $disbTx->id,
            'status' => 'active',
            'approval_date' => '2026-10-15 10:00:00',
            'description' => 'Trip Singapore 2026',
        ]);

        // Payroll for November 2026 (paid early morning December 1st!)
        $payrollNov = Payroll::create([
            'employee_id' => $emp->id,
            'period_month' => '2026-11',
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
            'basic_salary_earned' => 5000000,
            'total_deduction' => 2000000,
            'net_salary' => 3000000,
            'status' => 'paid',
            'payment_date' => '2026-12-01 04:07:00',
        ]);

        $inst = LoanInstallment::create([
            'loan_id' => $loan->id,
            'amount_paid' => 2000000,
            'payment_method' => 'payroll_deduction',
            'payroll_id' => $payrollNov->id,
            'status' => 'paid',
            'created_at' => '2026-12-01 04:07:00',
        ]);

        // Installment deposit processed on Dec 1st at 04:07 WIB but explicitly via Payroll 2026-11
        $repayTx = SavingTransaction::create([
            'user_id' => $emp->id,
            'savings_id' => $saving->id,
            'transaction_type' => 'deposit',
            'mandatory_amount' => 0,
            'secondary_amount' => 2000000,
            'status' => 'approved',
            'reference_type' => 'loan_installment_pool',
            'reference_id' => $inst->id,
            'description' => 'Pengembalian Kas Talangan Syirkah Sukarela (Trip Singapore 2026) via Payroll 2026-11',
            'created_at' => '2026-12-01 04:07:00',
        ]);

        // Auto-detected period_month must be 2026-11
        $this->assertEquals('2026-11', $repayTx->period_month);

        $this->actingAs($ownerUser);

        // 1. Filtering December 2026 MUST NOT include the Payroll 2026-11 repayment!
        Livewire::test(SavingTransactionComponent::class)
            ->set('activeTab', 'transactions')
            ->set('month', '2026-12')
            ->assertViewHas('filteredTransactionsCount', 0)
            ->assertViewHas('sukarelaCredit', 0.0)
            ->assertViewHas('totalCredit', 0.0)
            ->assertViewHas('loanSyirkah', function ($ls) {
                return (float) $ls['outstanding_display'] === 8000000.0
                    && (float) $ls['paid_display'] === 0.0
                    && (float) $ls['disbursed_display'] === 0.0
                    && $ls['active_count'] === 1;
            });

        // 2. Filtering November 2026 MUST include the Payroll 2026-11 repayment (+2.000.000) & track loan remaining 8.000.000
        Livewire::test(SavingTransactionComponent::class)
            ->set('activeTab', 'transactions')
            ->set('month', '2026-11')
            ->assertViewHas('filteredTransactionsCount', 1)
            ->assertViewHas('sukarelaCredit', 2000000.0)
            ->assertViewHas('totalCredit', 2000000.0)
            ->assertViewHas('loanSyirkah', function ($ls) {
                return (float) $ls['outstanding_display'] === 8000000.0
                    && (float) $ls['paid_display'] === 2000000.0
                    && (float) $ls['disbursed_display'] === 0.0
                    && $ls['outstanding_mom']['is_down'] === true
                    && $ls['outstanding_mom']['percent_text'] === '-20,0%';
            })
            ->assertSee('Periode Nov 2026');
    }
}

