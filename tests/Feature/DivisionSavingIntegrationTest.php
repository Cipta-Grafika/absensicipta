<?php

namespace Tests\Feature;

use App\Livewire\Admin\DivisionSavingComponent;
use App\Models\Division;
use App\Models\DivisionSavingTransaction;
use App\Models\DivisionWallet;
use App\Models\Education;
use App\Models\JobTitle;
use App\Models\User;
use App\Services\DivisionSavingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DivisionSavingIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private Division $div1;
    private Division $div2;
    private User $adminDiv1;
    private User $adminDiv2;
    private User $ownerUser;
    private User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $edu = Education::firstOrCreate(['name' => 'S1']);
        $job = JobTitle::firstOrCreate(['name' => 'Staff']);

        $this->div1 = Division::create(['name' => 'Divisi Percetakan']);
        $this->div2 = Division::create(['name' => 'Divisi Desain']);

        $this->adminDiv1 = User::factory()->create([
            'group' => 'admin',
            'division_id' => $this->div1->id,
            'education_id' => $edu->id,
            'job_title_id' => $job->id,
        ]);

        $this->adminDiv2 = User::factory()->create([
            'group' => 'admin',
            'division_id' => $this->div2->id,
            'education_id' => $edu->id,
            'job_title_id' => $job->id,
        ]);

        $this->ownerUser = User::factory()->create([
            'group' => 'owner',
            'division_id' => $this->div1->id,
            'education_id' => $edu->id,
            'job_title_id' => $job->id,
        ]);

        $this->regularUser = User::factory()->create([
            'group' => 'user',
            'division_id' => $this->div1->id,
            'education_id' => $edu->id,
            'job_title_id' => $job->id,
        ]);
    }

    public function test_admin_can_access_division_savings_routes(): void
    {
        $this->actingAs($this->adminDiv1)
            ->get(route('hr.division-savings'))
            ->assertStatus(200)
            ->assertSee('Tabungan Divisi');

        $this->actingAs($this->adminDiv1)
            ->get(route('payroll.division-savings'))
            ->assertStatus(200)
            ->assertSee('Tabungan Divisi');
    }

    public function test_open_transaction_modal_event_and_button_triggers_modal(): void
    {
        Livewire::actingAs($this->adminDiv1)
            ->test(DivisionSavingComponent::class)
            ->assertSet('showTransactionModal', false)
            ->dispatch('open-transaction-modal')
            ->assertSet('showTransactionModal', true)
            ->call('closeTransactionModal')
            ->assertSet('showTransactionModal', false)
            ->call('openTransactionModal')
            ->assertSet('showTransactionModal', true);
    }

    public function test_regular_user_is_strictly_forbidden_from_accessing_division_savings(): void
    {
        $this->actingAs($this->regularUser)
            ->get(route('hr.division-savings'))
            ->assertRedirect(route('home'));

        $this->actingAs($this->regularUser)
            ->get(route('payroll.division-savings'))
            ->assertStatus(403);
    }

    public function test_admin_is_strictly_scoped_to_own_division_wallets(): void
    {
        $wallet1 = DivisionWallet::create([
            'division_id' => $this->div1->id,
            'title' => 'Kas Produksi Percetakan',
            'current_balance' => 500000,
            'created_by' => $this->adminDiv1->id,
        ]);

        $wallet2 = DivisionWallet::create([
            'division_id' => $this->div2->id,
            'title' => 'Kas Studio Desain Rahasia',
            'current_balance' => 750000,
            'created_by' => $this->adminDiv2->id,
        ]);

        Livewire::actingAs($this->adminDiv1)
            ->test(DivisionSavingComponent::class)
            ->assertSee('Kas Produksi Percetakan')
            ->assertDontSee('Kas Studio Desain Rahasia');
    }

    public function test_admin_submission_creates_pending_transaction_without_altering_wallet_balance(): void
    {
        $wallet = DivisionWallet::create([
            'division_id' => $this->div1->id,
            'title' => 'Dana Sosial Divisi',
            'current_balance' => 100000,
            'created_by' => $this->adminDiv1->id,
        ]);

        Livewire::actingAs($this->adminDiv1)
            ->test(DivisionSavingComponent::class)
            ->call('openTransactionModal', $wallet->id, 'credit')
            ->set('form_amount', 150000)
            ->set('form_description', 'Setoran iuran kas mingguan')
            ->call('saveTransaction')
            ->assertHasNoErrors()
            ->assertDispatched('notify');

        // Saldo dompet TIDAK boleh bertambah sebelum disetujui Owner
        $wallet->refresh();
        $this->assertEquals(100000, $wallet->current_balance);

        $this->assertDatabaseHas('division_saving_transactions', [
            'division_id' => $this->div1->id,
            'wallet_id' => $wallet->id,
            'transaction_type' => 'credit',
            'status' => 'pending',
            'amount' => 150000,
            'balance_before' => null,
            'balance_after' => null,
            'created_by' => $this->adminDiv1->id,
            'approved_by' => null,
        ]);
    }

    public function test_owner_can_approve_pending_credit_transaction_and_balance_updates(): void
    {
        $wallet = DivisionWallet::create([
            'division_id' => $this->div1->id,
            'title' => 'Dana Taktis Lembur',
            'current_balance' => 100000,
            'created_by' => $this->adminDiv1->id,
        ]);

        $pendingTx = DivisionSavingService::recordTransaction(
            divisionId: $this->div1->id,
            walletOrTitle: $wallet,
            type: 'credit',
            amount: 200000,
            description: 'Penambahan kas taktis lembur',
            actor: $this->adminDiv1
        );

        $this->assertEquals('pending', $pendingTx->status);
        $this->assertEquals(100000, $wallet->fresh()->current_balance);

        // Owner melakukan approval
        Livewire::actingAs($this->ownerUser)
            ->test(DivisionSavingComponent::class)
            ->call('openApproveModal', $pendingTx->id)
            ->call('executeApprove')
            ->assertDispatched('notify');

        $pendingTx->refresh();
        $wallet->refresh();

        $this->assertEquals('approved', $pendingTx->status);
        $this->assertEquals($this->ownerUser->id, $pendingTx->approved_by);
        $this->assertNotNull($pendingTx->approved_at);
        $this->assertEquals(100000, (float) $pendingTx->balance_before);
        $this->assertEquals(300000, (float) $pendingTx->balance_after);
        $this->assertEquals(300000, (float) $wallet->current_balance);
    }

    public function test_admin_submission_debit_creates_pending_without_deducting_balance(): void
    {
        $wallet = DivisionWallet::create([
            'division_id' => $this->div1->id,
            'title' => 'Kas Konsumsi',
            'current_balance' => 200000,
            'created_by' => $this->adminDiv1->id,
        ]);

        Livewire::actingAs($this->adminDiv1)
            ->test(DivisionSavingComponent::class)
            ->call('openTransactionModal', $wallet->id, 'debit')
            ->set('form_amount', 75000)
            ->set('form_description', 'Beli snack lembur')
            ->call('saveTransaction')
            ->assertHasNoErrors()
            ->assertDispatched('notify');

        // Saldo dompet TIDAK boleh berkurang sebelum disetujui Owner
        $wallet->refresh();
        $this->assertEquals(200000, $wallet->current_balance);

        $this->assertDatabaseHas('division_saving_transactions', [
            'wallet_id' => $wallet->id,
            'transaction_type' => 'debit',
            'status' => 'pending',
            'amount' => 75000,
            'balance_after' => null,
        ]);
    }

    public function test_owner_can_approve_pending_debit_and_balance_deducts(): void
    {
        $wallet = DivisionWallet::create([
            'division_id' => $this->div1->id,
            'title' => 'Kas Operasional',
            'current_balance' => 500000,
            'created_by' => $this->adminDiv1->id,
        ]);

        $pendingTx = DivisionSavingService::recordTransaction(
            divisionId: $this->div1->id,
            walletOrTitle: $wallet,
            type: 'debit',
            amount: 150000,
            description: 'Beli kertas & tinta tambahan',
            actor: $this->adminDiv1
        );

        $this->assertEquals(500000, $wallet->fresh()->current_balance);

        Livewire::actingAs($this->ownerUser)
            ->test(DivisionSavingComponent::class)
            ->call('openApproveModal', $pendingTx->id)
            ->call('executeApprove')
            ->assertDispatched('notify');

        $wallet->refresh();
        $this->assertEquals(350000, $wallet->current_balance);

        $pendingTx->refresh();
        $this->assertEquals('approved', $pendingTx->status);
        $this->assertEquals(500000, (float) $pendingTx->balance_before);
        $this->assertEquals(350000, (float) $pendingTx->balance_after);
    }

    public function test_overdraft_protection_on_approval_blocks_insufficient_balance(): void
    {
        $wallet = DivisionWallet::create([
            'division_id' => $this->div1->id,
            'title' => 'Kas Kecil',
            'current_balance' => 50000,
            'created_by' => $this->adminDiv1->id,
        ]);

        $pendingTx = DivisionSavingService::recordTransaction(
            divisionId: $this->div1->id,
            walletOrTitle: $wallet,
            type: 'debit',
            amount: 100000,
            description: 'Pengeluaran melebihi saldo kas',
            actor: $this->adminDiv1
        );

        $component = Livewire::actingAs($this->ownerUser)
            ->test(DivisionSavingComponent::class)
            ->call('openApproveModal', $pendingTx->id)
            ->call('executeApprove');

        $this->assertStringContainsString('tidak mencukupi', $component->get('errorMessage'));

        // Saldo tetap 50.000 dan status transaksi tetap pending
        $wallet->refresh();
        $this->assertEquals(50000, $wallet->current_balance);
        $this->assertEquals('pending', $pendingTx->fresh()->status);
    }

    public function test_owner_can_reject_pending_transaction_with_reason(): void
    {
        $wallet = DivisionWallet::create([
            'division_id' => $this->div1->id,
            'title' => 'Kas Acara',
            'current_balance' => 100000,
            'created_by' => $this->adminDiv1->id,
        ]);

        $pendingTx = DivisionSavingService::recordTransaction(
            divisionId: $this->div1->id,
            walletOrTitle: $wallet,
            type: 'credit',
            amount: 50000,
            description: 'Setoran tanpa bukti transfer yang jelas',
            actor: $this->adminDiv1
        );

        Livewire::actingAs($this->ownerUser)
            ->test(DivisionSavingComponent::class)
            ->call('openRejectModal', $pendingTx->id)
            ->set('rejectionReason', 'Bukti transfer tidak valid / tidak terbaca')
            ->call('executeReject')
            ->assertDispatched('notify');

        $pendingTx->refresh();
        $this->assertEquals('rejected', $pendingTx->status);
        $this->assertEquals($this->ownerUser->id, $pendingTx->rejected_by);
        $this->assertEquals('Bukti transfer tidak valid / tidak terbaca', $pendingTx->rejection_note);

        // Saldo tidak berubah
        $wallet->refresh();
        $this->assertEquals(100000, $wallet->current_balance);
    }

    public function test_non_owner_cannot_approve_or_reject_transaction(): void
    {
        $wallet = DivisionWallet::create([
            'division_id' => $this->div1->id,
            'title' => 'Kas Perlengkapan',
            'current_balance' => 100000,
            'created_by' => $this->adminDiv1->id,
        ]);

        $pendingTx = DivisionSavingService::recordTransaction(
            divisionId: $this->div1->id,
            walletOrTitle: $wallet,
            type: 'credit',
            amount: 50000,
            description: 'Uji wewenang approval',
            actor: $this->adminDiv1
        );

        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        DivisionSavingService::approveTransaction($pendingTx, $this->adminDiv1);
    }

    public function test_admin_can_cancel_their_own_pending_submission(): void
    {
        $wallet = DivisionWallet::create([
            'division_id' => $this->div1->id,
            'title' => 'Kas Khusus',
            'current_balance' => 100000,
            'created_by' => $this->adminDiv1->id,
        ]);

        $pendingTx = DivisionSavingService::recordTransaction(
            divisionId: $this->div1->id,
            walletOrTitle: $wallet,
            type: 'credit',
            amount: 50000,
            description: 'Pengajuan salah ketik nominal',
            actor: $this->adminDiv1
        );

        Livewire::actingAs($this->adminDiv1)
            ->test(DivisionSavingComponent::class)
            ->call('cancelTransaction', $pendingTx->id)
            ->assertDispatched('notify');

        $this->assertDatabaseMissing('division_saving_transactions', [
            'id' => $pendingTx->id,
        ]);
    }

    public function test_owner_direct_transaction_is_auto_approved_by_default(): void
    {
        Livewire::actingAs($this->ownerUser)
            ->test(DivisionSavingComponent::class)
            ->set('selectedDivisionId', $this->div2->id)
            ->call('openTransactionModal')
            ->set('form_division_id', $this->div2->id)
            ->set('form_wallet_mode', 'new')
            ->set('form_new_wallet_title', 'Suntikan Modal Langsung Owner')
            ->set('form_type', 'credit')
            ->set('form_amount', 2000000)
            ->set('form_description', 'Injeksi modal langsung owner')
            ->set('form_auto_approve', true)
            ->call('saveTransaction')
            ->assertHasNoErrors()
            ->assertDispatched('notify');

        $this->assertDatabaseHas('division_wallets', [
            'division_id' => $this->div2->id,
            'title' => 'Suntikan Modal Langsung Owner',
            'current_balance' => 2000000,
        ]);

        $this->assertDatabaseHas('division_saving_transactions', [
            'division_id' => $this->div2->id,
            'status' => 'approved',
            'amount' => 2000000,
            'balance_after' => 2000000,
        ]);
    }

    public function test_identical_wallet_titles_can_coexist_independently_across_divisions(): void
    {
        $walletDiv1 = DivisionSavingService::findOrCreateWallet($this->div1->id, 'Kas Operasional', $this->adminDiv1);
        $walletDiv2 = DivisionSavingService::findOrCreateWallet($this->div2->id, 'Kas Operasional', $this->adminDiv2);

        $this->assertNotEquals($walletDiv1->id, $walletDiv2->id);
        $this->assertEquals($this->div1->id, $walletDiv1->division_id);
        $this->assertEquals($this->div2->id, $walletDiv2->division_id);

        DivisionSavingService::recordTransaction(
            divisionId: $this->div1->id,
            walletOrTitle: $walletDiv1,
            type: 'credit',
            amount: 100000,
            description: 'Setoran Divisi 1',
            actor: $this->ownerUser
        );

        DivisionSavingService::recordTransaction(
            divisionId: $this->div2->id,
            walletOrTitle: $walletDiv2,
            type: 'credit',
            amount: 500000,
            description: 'Setoran Divisi 2',
            actor: $this->ownerUser
        );

        $this->assertEquals(100000, $walletDiv1->fresh()->current_balance);
        $this->assertEquals(500000, $walletDiv2->fresh()->current_balance);
    }

    public function test_parse_amount_handles_indonesian_formats_and_rejects_invalid_inputs(): void
    {
        $this->assertSame(100_000_000, DivisionSavingService::parseAmount('100.000.000'));
        $this->assertSame(100_000_000, DivisionSavingService::parseAmount('100.000.000,00'));
        $this->assertSame(100_000_000, DivisionSavingService::parseAmount('100,000,000.00'));
        $this->assertSame(100_000_000, DivisionSavingService::parseAmount('Rp 100.000.000,-'));
        $this->assertSame(100_000_000, DivisionSavingService::parseAmount('IDR 100.000.000,00'));
        $this->assertSame(100_000_000, DivisionSavingService::parseAmount(100000000));
        $this->assertSame(100_000_000, DivisionSavingService::parseAmount(100000000.0));
        $this->assertSame(0, DivisionSavingService::parseAmount(''));
        $this->assertSame(0, DivisionSavingService::parseAmount(null));

        foreach (['100.000.000,50', '100.50', '-50000', '1.000.000.000.000', 'abc'] as $invalid) {
            try {
                DivisionSavingService::parseAmount($invalid);
                $this->fail("Expected InvalidArgumentException for input: {$invalid}");
            } catch (\InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_terbilang_formats_indonesian_amounts_accurately(): void
    {
        $this->assertSame('Nol', DivisionSavingService::terbilang(0));
        $this->assertSame('Seratus Juta', DivisionSavingService::terbilang(100_000_000));
        $this->assertSame('Satu Miliar', DivisionSavingService::terbilang(1_000_000_000));
        $this->assertSame('Seratus Sembilan Puluh Sembilan Juta', DivisionSavingService::terbilang(199_000_000));
        $this->assertSame('Lima Puluh Juta', DivisionSavingService::terbilang(50_000_000));
    }

    public function test_owner_can_edit_approved_transaction_and_recalculate_subsequent_balances(): void
    {
        $wallet = DivisionWallet::create([
            'division_id' => $this->div2->id,
            'title' => 'General SAVING',
            'current_balance' => 0,
            'created_by' => $this->ownerUser->id,
        ]);

        // Reproduksi kasus produksi: salah input 1 Miliar seharusnya 100 Juta
        $tx1 = DivisionSavingService::recordTransaction(
            divisionId: $this->div2->id,
            walletOrTitle: $wallet,
            type: 'credit',
            amount: 1_000_000_000,
            description: 'Tabungan Titipan Divisi CG',
            actor: $this->ownerUser,
            transactionDate: '2026-12-22',
            autoApprove: true
        );

        $tx2 = DivisionSavingService::recordTransaction(
            divisionId: $this->div2->id,
            walletOrTitle: $wallet,
            type: 'credit',
            amount: 99_000_000,
            description: 'saldo awal 1jt +99jt',
            actor: $this->ownerUser,
            transactionDate: '2026-12-22',
            autoApprove: true
        );

        $this->assertEquals(1_099_000_000, (float) $wallet->fresh()->current_balance);

        Livewire::actingAs($this->ownerUser)
            ->test(DivisionSavingComponent::class)
            ->set('selectedDivisionId', $this->div2->id)
            ->call('openEditTransactionModal', $tx1->id)
            ->set('edit_amount', '100.000.000,00')
            ->set('edit_reason', 'Koreksi kelebihan satu angka nol (1 Miliar -> 100 Juta)')
            ->set('edit_confirm_large_amount', true)
            ->call('saveEditedTransaction')
            ->assertHasNoErrors()
            ->assertDispatched('notify');

        $tx1->refresh();
        $tx2->refresh();
        $wallet->refresh();

        $this->assertEquals(100_000_000, (float) $tx1->amount);
        $this->assertEquals(0, (float) $tx1->balance_before);
        $this->assertEquals(100_000_000, (float) $tx1->balance_after);
        $this->assertEquals(100_000_000, (float) $tx2->balance_before);
        $this->assertEquals(199_000_000, (float) $tx2->balance_after);
        $this->assertEquals(199_000_000, (float) $wallet->current_balance);

        if (DivisionSavingTransaction::hasEditAuditColumns()) {
            $this->assertEquals($this->ownerUser->id, $tx1->updated_by);
            $this->assertNotNull($tx1->last_edited_at);
            $this->assertStringContainsString('Koreksi kelebihan satu angka nol', (string) $tx1->last_edit_note);
        }
    }

    public function test_edit_approved_transaction_rolls_back_on_chronological_overdraft(): void
    {
        $wallet = DivisionWallet::create([
            'division_id' => $this->div1->id,
            'title' => 'Kas Operasional',
            'current_balance' => 0,
            'created_by' => $this->ownerUser->id,
        ]);

        $txCredit = DivisionSavingService::recordTransaction(
            divisionId: $this->div1->id,
            walletOrTitle: $wallet,
            type: 'credit',
            amount: 500_000,
            description: 'Setoran awal',
            actor: $this->ownerUser,
            transactionDate: '2026-12-01',
            autoApprove: true
        );

        DivisionSavingService::recordTransaction(
            divisionId: $this->div1->id,
            walletOrTitle: $wallet,
            type: 'debit',
            amount: 400_000,
            description: 'Belanja peralatan',
            actor: $this->ownerUser,
            transactionDate: '2026-12-02',
            autoApprove: true
        );

        // Mengubah credit dari 500.000 menjadi 300.000 harus gagal karena debit 400.000 membuat saldo minus
        $component = Livewire::actingAs($this->ownerUser)
            ->test(DivisionSavingComponent::class)
            ->call('openEditTransactionModal', $txCredit->id)
            ->set('edit_amount', 300_000)
            ->set('edit_reason', 'Uji proteksi saldo minus')
            ->call('saveEditedTransaction');

        $this->assertStringContainsString('minus', $component->get('editErrorMessage'));
        $this->assertEquals(500_000, (float) $txCredit->fresh()->amount);
        $this->assertEquals(100_000, (float) $wallet->fresh()->current_balance);
    }

    public function test_owner_moving_approved_transaction_across_wallets_recalculates_both(): void
    {
        $walletA = DivisionWallet::create([
            'division_id' => $this->div1->id,
            'title' => 'Dompet A',
            'current_balance' => 0,
            'created_by' => $this->ownerUser->id,
        ]);
        $walletB = DivisionWallet::create([
            'division_id' => $this->div1->id,
            'title' => 'Dompet B',
            'current_balance' => 0,
            'created_by' => $this->ownerUser->id,
        ]);

        $tx = DivisionSavingService::recordTransaction(
            divisionId: $this->div1->id,
            walletOrTitle: $walletA,
            type: 'credit',
            amount: 250_000,
            description: 'Salah pilih dompet',
            actor: $this->ownerUser,
            autoApprove: true
        );

        DivisionSavingService::updateTransaction($tx, [
            'wallet_id' => $walletB->id,
            'transaction_type' => 'credit',
            'amount' => 250_000,
            'transaction_date' => $tx->transaction_date->toDateString(),
            'description' => 'Dipindahkan ke Dompet B',
            'edit_reason' => 'Koreksi alokasi dompet',
        ], $this->ownerUser);

        $this->assertEquals(0, (float) $walletA->fresh()->current_balance);
        $this->assertEquals(250_000, (float) $walletB->fresh()->current_balance);
        $this->assertEquals($walletB->id, $tx->fresh()->wallet_id);
    }

    public function test_admin_can_edit_own_pending_but_not_approved_or_rejected(): void
    {
        $wallet = DivisionWallet::create([
            'division_id' => $this->div1->id,
            'title' => 'Kas Tim',
            'current_balance' => 100_000,
            'created_by' => $this->adminDiv1->id,
        ]);

        $pendingTx = DivisionSavingService::recordTransaction(
            divisionId: $this->div1->id,
            walletOrTitle: $wallet,
            type: 'credit',
            amount: 50_000,
            description: 'Pengajuan awal admin',
            actor: $this->adminDiv1
        );

        Livewire::actingAs($this->adminDiv1)
            ->test(DivisionSavingComponent::class)
            ->call('openEditTransactionModal', $pendingTx->id)
            ->set('edit_amount', '75.000')
            ->set('edit_description', 'Revisi pengajuan admin')
            ->call('saveEditedTransaction')
            ->assertHasNoErrors()
            ->assertDispatched('notify');

        $this->assertEquals(75_000, (float) $pendingTx->fresh()->amount);
        $this->assertEquals(100_000, (float) $wallet->fresh()->current_balance);

        // Approved transaction cannot be edited by Admin
        $approvedTx = DivisionSavingService::approveTransaction($pendingTx, $this->ownerUser);
        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        DivisionSavingService::updateTransaction($approvedTx, [
            'amount' => 10_000,
            'description' => 'Coba ubah approved',
            'edit_reason' => 'Tidak berwenang',
        ], $this->adminDiv1);
    }

    public function test_large_amount_requires_explicit_confirmation_checkbox(): void
    {
        $wallet = DivisionWallet::create([
            'division_id' => $this->div1->id,
            'title' => 'Kas Besar',
            'current_balance' => 0,
            'created_by' => $this->ownerUser->id,
        ]);

        Livewire::actingAs($this->ownerUser)
            ->test(DivisionSavingComponent::class)
            ->call('openTransactionModal', $wallet->id, 'credit')
            ->set('form_amount', '100.000.000')
            ->set('form_description', 'Setoran besar tanpa centang konfirmasi')
            ->call('saveTransaction')
            ->assertHasErrors(['form_confirm_large_amount']);

        $this->assertEquals(0, (float) $wallet->fresh()->current_balance);

        Livewire::actingAs($this->ownerUser)
            ->test(DivisionSavingComponent::class)
            ->call('openTransactionModal', $wallet->id, 'credit')
            ->set('form_amount', '100.000.000,00')
            ->set('form_description', 'Setoran besar terkonfirmasi')
            ->set('form_confirm_large_amount', true)
            ->call('saveTransaction')
            ->assertHasNoErrors()
            ->assertDispatched('notify');

        $this->assertEquals(100_000_000, (float) $wallet->fresh()->current_balance);
    }

    public function test_rejected_transaction_cannot_be_edited(): void
    {
        $wallet = DivisionWallet::create([
            'division_id' => $this->div1->id,
            'title' => 'Kas Uji',
            'current_balance' => 100_000,
            'created_by' => $this->adminDiv1->id,
        ]);

        $pendingTx = DivisionSavingService::recordTransaction(
            divisionId: $this->div1->id,
            walletOrTitle: $wallet,
            type: 'credit',
            amount: 50_000,
            description: 'Pengajuan ditolak',
            actor: $this->adminDiv1
        );
        DivisionSavingService::rejectTransaction($pendingTx, $this->ownerUser, 'Tidak sesuai');

        $this->expectException(\RuntimeException::class);
        DivisionSavingService::updateTransaction($pendingTx, [
            'amount' => 50_000,
            'description' => 'Coba edit rejected',
        ], $this->ownerUser);
    }
}
