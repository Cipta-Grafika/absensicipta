<?php

namespace App\Livewire\Payroll;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\SavingTransaction;
use App\Models\SavingWithdrawal;
use App\Models\Loan;
use App\Models\User;
use App\Models\Saving;
use App\Models\Division;
use App\Services\SavingTransactionService;
use App\Exports\SavingTransactionsExport;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class SavingTransactionComponent extends Component
{
    use WithPagination, WithFileUploads;

    // Active View Tab ('transactions' or 'withdrawals') - Default to transactions
    public $activeTab = 'transactions';

    // Filters for Mutasi Transaksi
    public $search = '';
    public $month = '';
    public $type = '';
    public $division = '';
    public $statusFilter = ''; // '', 'pending', 'approved', 'rejected'

    // Filters for Pengajuan Penarikan
    public $withdrawalSearch = '';
    public $withdrawalMonth = '';
    public $withdrawalStatusFilter = ''; // '', 'pending', 'accepted', 'paid', 'rejected'
    public $withdrawalDivision = '';

    // Bulk Actions State (Mutasi)
    public $selectedTransactions = [];
    public $selectAll = false;

    // Modal Pencairan Langsung (Admin Mutasi)
    public $withdrawalModalOpen = false;
    public $withdrawal_user_id = '';
    public $withdrawal_savings_id = '';
    public $withdrawal_amount = 0;
    public $withdrawal_type = 'secondary'; // mandatory or secondary
    public $withdrawal_description = '';
    public $withdrawal_transfer_proof = null;

    // Modal Pembayaran Penarikan Syirkah (Upload Bukti Transfer)
    public $payWithdrawalModalOpen = false;
    public $payingWithdrawalId = null;
    public $payingWithdrawal = null;
    public $paymentProof = null;
    public $paymentNote = '';

    // Viewer Bukti Transfer (Lightbox Modal)
    public $selectedProofUrl = null;
    public $isProofModalOpen = false;

    // Modal Upload / Edit Bukti Transfer (Belakangan / Re-upload)
    public $isUploadProofModalOpen = false;

    // Modal Inspector Status Bot Transfer (Pak Fathi)
    public $transferDeliveryModalOpen = false;
    public $selectedWithdrawalForDelivery = null;
    public $selectedTransferDeliveryData = null;
    public $proofTargetType = 'withdrawal'; // 'withdrawal' or 'transaction'
    public $proofTargetId = null;
    public $proofTargetModel = null;
    public $newTransferProof = null;

    // Modal Setoran Langsung (Admin Mutasi / Anggota Non-Absen)
    public $depositModalOpen = false;
    public $deposit_user_id = '';
    public $deposit_savings_id = '';
    public $deposit_mandatory_amount = 0;
    public $deposit_secondary_amount = 0;
    public $deposit_description = '';
    public $deposit_date = '';
    public $deposit_transfer_proof = null;

    // Modal Edit Nominal (Khusus Syirkah Group / Owner)
    public $editNominalModalOpen = false;
    public $editingTransactionId = null;
    public $edit_mandatory_amount = 0;
    public $edit_secondary_amount = 0;
    public $edit_description = '';
    public $editingTransaction = null;

    // Modal Reject Mutasi
    public $rejectModalOpen = false;
    public $rejectTransactionId = null;
    public $rejection_reason = '';
    public $isBulkReject = false;

    // Modal Delete Permanent Mutasi
    public $isDeleteModalOpen = false;
    public $deleteTransactionId = null;
    public $isBulkDelete = false;

    // Modal Reject Pengajuan Penarikan
    public $rejectWithdrawalModalOpen = false;
    public $rejectWithdrawalId = null;
    public $withdrawalRejectionReason = '';

    // Modal Owner Approval Pengajuan Penarikan
    public $ownerApproveModalOpen = false;
    public $ownerApproveWithdrawalId = null;
    public $ownerApprovedAmount = 0;
    public $ownerApproveNote = '';
    public $selectedOwnerWithdrawal = null;

    // Modal Detail Pengajuan Penarikan
    public $detailWithdrawalModalOpen = false;
    public $selectedWithdrawal = null;

    protected $queryString = [
        'activeTab' => ['except' => 'transactions'],
        'statusFilter' => ['except' => ''],
        'month' => ['except' => ''],
        'type' => ['except' => ''],
        'division' => ['except' => ''],
        'withdrawalStatusFilter' => ['except' => ''],
    ];

    public function mount()
    {
        if (Auth::user()?->isSuperadmin) {
            abort(403, 'Akses Ditolak: Role Superadmin tidak memiliki akses ke fitur Syirkah.');
        }

        \App\Services\LoanService::cleanInvalidPoolTransactions();
    }

    public function setActiveTab($tab)
    {
        $this->activeTab = $tab;
        $this->resetPage('transactionsPage');
        $this->resetPage('withdrawalsPage');
    }

    public function updatedSelectAll($value)
    {
        if ($value) {
            $query = $this->buildTransactionsQuery();
            $this->selectedTransactions = $query->pluck('id')->map(fn($id) => (string)$id)->toArray();
        } else {
            $this->selectedTransactions = [];
        }
    }

    public function updatingSearch()
    {
        $this->resetPage('transactionsPage');
        $this->selectedTransactions = [];
        $this->selectAll = false;
    }

    public function updatingMonth()
    {
        $this->resetPage('transactionsPage');
        $this->selectedTransactions = [];
        $this->selectAll = false;
    }

    public function updatingType()
    {
        $this->resetPage('transactionsPage');
        $this->selectedTransactions = [];
        $this->selectAll = false;
    }

    public function updatingDivision()
    {
        $this->resetPage('transactionsPage');
        $this->selectedTransactions = [];
        $this->selectAll = false;
    }

    public function updatingStatusFilter()
    {
        $this->resetPage('transactionsPage');
        $this->selectedTransactions = [];
        $this->selectAll = false;
    }

    public function updatingWithdrawalSearch()
    {
        $this->resetPage('withdrawalsPage');
    }

    public function updatingWithdrawalMonth()
    {
        $this->resetPage('withdrawalsPage');
    }

    public function updatingWithdrawalStatusFilter()
    {
        $this->resetPage('withdrawalsPage');
    }

    public function updatingWithdrawalDivision()
    {
        $this->resetPage('withdrawalsPage');
    }

    public function resetFilters()
    {
        $this->search = '';
        $this->month = '';
        $this->type = '';
        $this->division = '';
        $this->statusFilter = '';
        $this->withdrawalSearch = '';
        $this->withdrawalMonth = '';
        $this->withdrawalStatusFilter = '';
        $this->withdrawalDivision = '';
        $this->selectedTransactions = [];
        $this->selectAll = false;
        $this->resetPage('transactionsPage');
        $this->resetPage('withdrawalsPage');
    }

    public function exportExcel()
    {
        $user = Auth::user();
        if (!$user || $user->isSuperadmin) {
            abort(403, 'Akses Ditolak: Role Superadmin tidak memiliki akses ke fitur Syirkah.');
        }

        if ($user->group === 'admin' && !$user->isSyirkah && !$user->isOwner && !$user->isPayroll) {
            $divisionFilter = $user->hasMultipleDivisions() ? null : $user->division_id;
        } else {
            $divisionFilter = $this->division ? (int) $this->division : null;
        }

        $dateSuffix = $this->month ? str_replace('-', '', $this->month) : date('Ymd');
        $filename = 'Laporan_Mutasi_Syirkah_' . $dateSuffix . '_' . date('His') . '.xlsx';

        return Excel::download(
            new SavingTransactionsExport(
                month: $this->month ?: null,
                type: $this->type ?: null,
                divisionId: $divisionFilter,
                statusFilter: $this->statusFilter ?: null,
                search: $this->search ?: null
            ),
            $filename
        );
    }

    /* =========================================================================
     * MUTASI TRANSACTIONS ACTIONS
     * ========================================================================= */

    public function approve($transactionId)
    {
        $user = Auth::user();
        if (!$user || $user->isSuperadmin) {
            abort(403, 'Akses Ditolak: Role Superadmin tidak memiliki akses ke fitur Syirkah.');
        }

        $tx = SavingTransaction::with('user')->findOrFail($transactionId);

        if ($user->group === 'admin' && !$user->isSyirkah && !$user->isOwner && !$user->isPayroll) {
            if (!$user->hasDivisionAccess($tx->user?->division_id)) {
                abort(403, 'Akses Ditolak: Anda hanya berwenang menyetujui mutasi karyawan di divisi Anda.');
            }
        } elseif (!$user->isSyirkah && !$user->isOwner && !$user->isPayroll) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk menyetujui mutasi.');
        }

        SavingTransactionService::approveTransaction($transactionId, Auth::id());
        $this->dispatch('notify', 'Mutasi syirkah berhasil disetujui & saldo berhasil diperbarui.');
    }

    public function openRejectModal($transactionId)
    {
        $user = Auth::user();
        if (!$user || $user->isSuperadmin) {
            abort(403, 'Akses Ditolak: Role Superadmin tidak memiliki akses ke fitur Syirkah.');
        }

        $tx = SavingTransaction::with('user')->findOrFail($transactionId);

        if ($user->group === 'admin' && !$user->isSyirkah && !$user->isOwner && !$user->isPayroll) {
            if (!$user->hasDivisionAccess($tx->user?->division_id)) {
                abort(403, 'Akses Ditolak: Anda hanya berwenang menolak mutasi karyawan di divisi Anda.');
            }
        } elseif (!$user->isSyirkah && !$user->isOwner && !$user->isPayroll) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk menolak mutasi.');
        }

        $this->rejectTransactionId = $transactionId;
        $this->isBulkReject = false;
        $this->rejection_reason = '';
        $this->rejectModalOpen = true;
    }

    public function openBulkRejectModal()
    {
        $user = Auth::user();
        if (!$user || $user->isSuperadmin || (!$user->isSyirkah && !$user->isOwner)) {
            abort(403, 'Akses Ditolak: Hanya user dengan role Syirkah / Owner yang berhak menolak mutasi massal.');
        }

        if (empty($this->selectedTransactions)) {
            $this->dispatch('notify', 'Pilih minimal satu transaksi untuk ditolak.');
            return;
        }

        $this->isBulkReject = true;
        $this->rejectTransactionId = null;
        $this->rejection_reason = '';
        $this->rejectModalOpen = true;
    }

    public function closeRejectModal()
    {
        $this->rejectModalOpen = false;
        $this->rejectTransactionId = null;
        $this->rejection_reason = '';
        $this->isBulkReject = false;
    }

    public function submitReject()
    {
        $user = Auth::user();
        if (!$user || $user->isSuperadmin) {
            abort(403, 'Akses Ditolak: Role Superadmin tidak memiliki akses ke fitur Syirkah.');
        }

        if ($this->isBulkReject) {
            if (!$user->isSyirkah && !$user->isOwner) {
                abort(403, 'Akses Ditolak: Hanya user dengan role Syirkah / Owner yang berhak menolak mutasi massal.');
            }
            $count = SavingTransactionService::bulkReject(
                $this->selectedTransactions,
                Auth::id(),
                $this->rejection_reason ?: 'Ditolak oleh admin'
            );
            $this->selectedTransactions = [];
            $this->selectAll = false;
            $this->dispatch('notify', "Sebanyak {$count} transaksi syirkah berhasil ditolak.");
        } else {
            $tx = SavingTransaction::with('user')->findOrFail($this->rejectTransactionId);
            if ($user->group === 'admin' && !$user->isSyirkah && !$user->isOwner && !$user->isPayroll) {
                if (!$user->hasDivisionAccess($tx->user?->division_id)) {
                    abort(403, 'Akses Ditolak: Anda hanya berwenang menolak mutasi karyawan di divisi Anda.');
                }
            } elseif (!$user->isSyirkah && !$user->isOwner && !$user->isPayroll) {
                abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk menolak mutasi.');
            }

            SavingTransactionService::rejectTransaction(
                $this->rejectTransactionId,
                Auth::id(),
                $this->rejection_reason ?: 'Ditolak oleh admin'
            );
            $this->dispatch('notify', 'Mutasi syirkah berhasil ditolak.');
        }

        $this->closeRejectModal();
    }

    public function bulkApprove()
    {
        $user = Auth::user();
        if (!$user || $user->isSuperadmin || (!$user->isSyirkah && !$user->isOwner)) {
            abort(403, 'Akses Ditolak: Hanya user dengan role Syirkah / Owner yang berhak menyetujui mutasi massal.');
        }

        if (empty($this->selectedTransactions)) {
            $this->dispatch('notify', 'Pilih minimal satu transaksi untuk disetujui.');
            return;
        }

        $count = SavingTransactionService::bulkApprove($this->selectedTransactions, Auth::id());
        $this->selectedTransactions = [];
        $this->selectAll = false;
        $this->dispatch('notify', "Sebanyak {$count} transaksi syirkah berhasil disetujui & saldo berhasil diperbarui.");
    }

    public function openDeleteModal($transactionId)
    {
        $user = Auth::user();
        if (!$user || $user->isSuperadmin || (!$user->isSyirkah && !$user->isOwner)) {
            abort(403, 'Akses Ditolak: Hanya user dengan role Syirkah / Owner yang berhak menghapus data mutasi.');
        }

        $this->deleteTransactionId = $transactionId;
        $this->isBulkDelete = false;
        $this->isDeleteModalOpen = true;
    }

    public function openBulkDeleteModal()
    {
        $user = Auth::user();
        if (!$user || $user->isSuperadmin || (!$user->isSyirkah && !$user->isOwner)) {
            abort(403, 'Akses Ditolak: Hanya user dengan role Syirkah / Owner yang berhak menghapus data mutasi.');
        }

        if (empty($this->selectedTransactions)) {
            $this->dispatch('notify', 'Pilih minimal satu transaksi untuk dihapus.');
            return;
        }

        $this->isBulkDelete = true;
        $this->deleteTransactionId = null;
        $this->isDeleteModalOpen = true;
    }

    public function closeDeleteModal()
    {
        $this->isDeleteModalOpen = false;
        $this->deleteTransactionId = null;
        $this->isBulkDelete = false;
    }

    public function confirmDelete()
    {
        $user = Auth::user();
        if (!$user || $user->isSuperadmin || (!$user->isSyirkah && !$user->isOwner)) {
            abort(403, 'Akses Ditolak: Hanya user dengan role Syirkah / Owner yang berhak menghapus data mutasi.');
        }

        if ($this->isBulkDelete) {
            $count = SavingTransactionService::bulkDelete($this->selectedTransactions);
            $this->selectedTransactions = [];
            $this->selectAll = false;
            $this->dispatch('notify', "Sebanyak {$count} data mutasi syirkah berhasil dihapus permanen & saldo berjalan dihitung ulang.");
        } else {
            SavingTransactionService::deleteTransaction($this->deleteTransactionId);
            $this->dispatch('notify', 'Data mutasi syirkah berhasil dihapus permanen & saldo berjalan dihitung ulang.');
        }

        $this->closeDeleteModal();
    }

    public function openEditNominalModal($transactionId)
    {
        $user = Auth::user();
        if (!$user || $user->isSuperadmin || (!$user->isSyirkah && !$user->isOwner)) {
            abort(403, 'Akses Ditolak: Hanya role Syirkah / Owner yang berhak mengedit nominal mutasi.');
        }

        $tx = SavingTransaction::with(['user', 'masterSaving'])->findOrFail($transactionId);
        $this->editingTransactionId = $tx->id;
        $this->editingTransaction = $tx;
        $this->edit_mandatory_amount = (float) $tx->mandatory_amount;
        $this->edit_secondary_amount = (float) $tx->secondary_amount;
        $this->edit_description = $tx->description ?: '';
        $this->editNominalModalOpen = true;
    }

    public function closeEditNominalModal()
    {
        $this->editNominalModalOpen = false;
        $this->editingTransactionId = null;
        $this->editingTransaction = null;
        $this->reset(['edit_mandatory_amount', 'edit_secondary_amount', 'edit_description']);
    }

    public function updateNominal()
    {
        $user = Auth::user();
        if (!$user || $user->isSuperadmin || (!$user->isSyirkah && !$user->isOwner)) {
            abort(403, 'Akses Ditolak: Hanya role Syirkah / Owner yang berhak mengedit nominal mutasi.');
        }

        $this->validate([
            'edit_mandatory_amount' => 'required|numeric|min:0',
            'edit_secondary_amount' => 'required|numeric|min:0',
            'edit_description' => 'nullable|string|max:255',
        ], [
            'edit_mandatory_amount.required' => 'Nominal Mutasi Wajib wajib diisi.',
            'edit_mandatory_amount.numeric' => 'Nominal Mutasi Wajib harus berupa angka.',
            'edit_mandatory_amount.min' => 'Nominal Mutasi Wajib tidak boleh negatif.',
            'edit_secondary_amount.required' => 'Nominal Mutasi Sukarela wajib diisi.',
            'edit_secondary_amount.numeric' => 'Nominal Mutasi Sukarela harus berupa angka.',
            'edit_secondary_amount.min' => 'Nominal Mutasi Sukarela tidak boleh negatif.',
        ]);

        $tx = SavingTransaction::findOrFail($this->editingTransactionId);

        DB::transaction(function () use ($tx) {
            $tx->update([
                'mandatory_amount' => $this->edit_mandatory_amount,
                'secondary_amount' => $this->edit_secondary_amount,
                'description' => $this->edit_description ?: $tx->description,
                'updated_at' => now(),
            ]);

            SavingTransactionService::recalculateUserTransactions($tx->user_id, $tx->savings_id);
        });

        $this->closeEditNominalModal();
        $this->dispatch('notify', 'Data mutasi syirkah berhasil diperbarui.');
    }

    #[On('open-deposit-modal')]
    public function openDepositModal()
    {
        $this->reset(['deposit_user_id', 'deposit_savings_id', 'deposit_mandatory_amount', 'deposit_secondary_amount', 'deposit_description', 'deposit_date', 'deposit_transfer_proof']);
        $this->deposit_date = date('Y-m-d');
        $defaultSaving = Saving::first();
        if ($defaultSaving) {
            $this->deposit_savings_id = $defaultSaving->id;
            $this->deposit_mandatory_amount = (float)$defaultSaving->mandatory_savings;
            $this->deposit_secondary_amount = (float)$defaultSaving->secondary_savings;
        }
        $this->depositModalOpen = true;
    }

    public function updatedDepositSavingsId($val)
    {
        if ($val) {
            $s = Saving::find($val);
            if ($s) {
                if ($this->deposit_mandatory_amount == 0) {
                    $this->deposit_mandatory_amount = (float)$s->mandatory_savings;
                }
                if ($this->deposit_secondary_amount == 0) {
                    $this->deposit_secondary_amount = (float)$s->secondary_savings;
                }
            }
        }
    }

    public function closeDepositModal()
    {
        $this->depositModalOpen = false;
        $this->deposit_transfer_proof = null;
    }

    public function processDeposit()
    {
        $user = Auth::user();
        if (!$user || $user->isSuperadmin) {
            abort(403, 'Akses Ditolak: Role Superadmin tidak memiliki akses ke fitur Syirkah.');
        }

        $this->validate([
            'deposit_user_id' => 'required|exists:users,id',
            'deposit_savings_id' => 'required|exists:savings,id',
            'deposit_mandatory_amount' => 'required|numeric|min:0',
            'deposit_secondary_amount' => 'required|numeric|min:0',
            'deposit_date' => 'nullable|date',
            'deposit_transfer_proof' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ], [
            'deposit_user_id.required' => 'Pilih karyawan / anggota syirkah.',
            'deposit_savings_id.required' => 'Pilih program syirkah.',
            'deposit_transfer_proof.mimes' => 'Format bukti transfer harus JPG, PNG, WEBP, atau PDF.',
            'deposit_transfer_proof.max' => 'Ukuran bukti transfer maksimal 5MB.',
        ]);

        $mandAmount = (float) $this->deposit_mandatory_amount;
        $secAmount = (float) $this->deposit_secondary_amount;

        if ($mandAmount <= 0 && $secAmount <= 0) {
            $this->addError('deposit_mandatory_amount', 'Salah satu nominal (Wajib atau Sukarela) harus lebih dari 0.');
            return;
        }

        $targetUser = User::onlyWorkingEmployee()->findOrFail($this->deposit_user_id);

        if ($user->group === 'admin' && !$user->isSyirkah && !$user->isOwner && !$user->isPayroll) {
            if (!$user->hasDivisionAccess($targetUser->division_id)) {
                abort(403, 'Akses Ditolak: Anda hanya berwenang mencatat setoran anggota di divisi Anda.');
            }
        }

        DB::beginTransaction();
        try {
            $isDirectApproved = $user->isSyirkah || $user->isOwner || $user->isPayroll;

            $proofPath = null;
            if ($this->deposit_transfer_proof) {
                $proofPath = $this->deposit_transfer_proof->store('syirkah/proofs', 'public');
            }

            $txDate = !empty($this->deposit_date) ? Carbon::parse($this->deposit_date . ' ' . date('H:i:s')) : now();

            $tx = SavingTransaction::create([
                'user_id' => $this->deposit_user_id,
                'savings_id' => $this->deposit_savings_id,
                'transaction_type' => 'deposit',
                'mandatory_amount' => $mandAmount,
                'secondary_amount' => $secAmount,
                'balance_mandatory' => 0,
                'balance_secondary' => 0,
                'status' => $isDirectApproved ? 'approved' : 'pending',
                'approved_by' => $isDirectApproved ? Auth::id() : null,
                'approval_date' => $isDirectApproved ? now() : null,
                'description' => $this->deposit_description ?: 'Setoran Syirkah Manual',
                'transfer_proof' => $proofPath,
                'created_at' => $txDate,
                'updated_at' => now(),
            ]);

            if ($isDirectApproved) {
                SavingTransactionService::recalculateUserTransactions($this->deposit_user_id, $this->deposit_savings_id);
            }

            DB::commit();
            $this->closeDepositModal();
            $this->dispatch('notify', 'Setoran syirkah manual berhasil dicatat & saldo diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            $this->addError('deposit_user_id', 'Gagal memproses setoran: ' . $e->getMessage());
        }
    }

    #[On('open-withdrawal-modal')]
    public function openWithdrawalModal()
    {
        $this->reset(['withdrawal_user_id', 'withdrawal_savings_id', 'withdrawal_amount', 'withdrawal_description', 'withdrawal_type', 'withdrawal_transfer_proof']);
        $this->withdrawal_savings_id = Saving::first()?->id ?? '';
        $this->withdrawal_type = 'secondary';
        $this->withdrawalModalOpen = true;
    }

    public function closeWithdrawalModal()
    {
        $this->withdrawalModalOpen = false;
        $this->withdrawal_transfer_proof = null;
    }

    public function processWithdrawal()
    {
        $this->validate([
            'withdrawal_user_id' => 'required|exists:users,id',
            'withdrawal_savings_id' => 'required|exists:savings,id',
            'withdrawal_amount' => 'required|numeric|min:1',
            'withdrawal_type' => 'required|in:mandatory,secondary,both',
            'withdrawal_transfer_proof' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ], [
            'withdrawal_transfer_proof.mimes' => 'Format bukti transfer harus JPG, PNG, WEBP, atau PDF.',
            'withdrawal_transfer_proof.max' => 'Ukuran bukti transfer maksimal 5MB.',
        ]);

        $user = User::onlyWorkingEmployee()->findOrFail($this->withdrawal_user_id);

        DB::beginTransaction();
        try {
            $summary = \App\Models\SavingSummary::firstOrCreate(
                ['user_id' => $this->withdrawal_user_id, 'savings_id' => $this->withdrawal_savings_id],
                ['total_mandatory' => 0, 'total_secondary' => 0]
            );
            $balanceMandatory = $summary->total_mandatory;
            $balanceSecondary = $summary->total_secondary;

            $withdrawMandatory = 0;
            $withdrawSecondary = 0;

            if ($this->withdrawal_type === 'mandatory') {
                if ($this->withdrawal_amount > $balanceMandatory) {
                    $this->addError('withdrawal_amount', 'Saldo Wajib tidak mencukupi (Tersedia: Rp ' . number_format($balanceMandatory, 0, ',', '.') . ').');
                    DB::rollBack();
                    return;
                }
                $withdrawMandatory = $this->withdrawal_amount;
            } elseif ($this->withdrawal_type === 'secondary') {
                if ($this->withdrawal_amount > $balanceSecondary) {
                    $this->addError('withdrawal_amount', 'Saldo Sukarela tidak mencukupi (Tersedia: Rp ' . number_format($balanceSecondary, 0, ',', '.') . ').');
                    DB::rollBack();
                    return;
                }
                $withdrawSecondary = $this->withdrawal_amount;
            } elseif ($this->withdrawal_type === 'both') {
                if ($this->withdrawal_amount > ($balanceMandatory + $balanceSecondary)) {
                    $this->addError('withdrawal_amount', 'Total Saldo (Wajib + Sukarela) tidak mencukupi.');
                    DB::rollBack();
                    return;
                }
                
                if ($this->withdrawal_amount <= $balanceSecondary) {
                    $withdrawSecondary = $this->withdrawal_amount;
                } else {
                    $withdrawSecondary = $balanceSecondary;
                    $withdrawMandatory = $this->withdrawal_amount - $balanceSecondary;
                }
            }

            $newBalanceMandatory = max(0, $balanceMandatory - $withdrawMandatory);
            $newBalanceSecondary = max(0, $balanceSecondary - $withdrawSecondary);

            $isDirectApproved = Auth::user()?->isSyirkah || Auth::user()?->isSuperadmin || Auth::user()?->isOwner;

            $directProofPath = null;
            if ($this->withdrawal_transfer_proof) {
                $directProofPath = $this->withdrawal_transfer_proof->store('syirkah/proofs', 'public');
            }

            SavingTransaction::create([
                'user_id' => $this->withdrawal_user_id,
                'savings_id' => $this->withdrawal_savings_id,
                'transaction_type' => 'withdrawal',
                'mandatory_amount' => $withdrawMandatory,
                'secondary_amount' => $withdrawSecondary,
                'balance_mandatory' => $isDirectApproved ? $newBalanceMandatory : 0,
                'balance_secondary' => $isDirectApproved ? $newBalanceSecondary : 0,
                'status' => $isDirectApproved ? 'approved' : 'pending',
                'approved_by' => $isDirectApproved ? Auth::id() : null,
                'approval_date' => $isDirectApproved ? now() : null,
                'description' => $this->withdrawal_description ?: 'Pencairan Syirkah',
                'transfer_proof' => $directProofPath,
            ]);

            if ($isDirectApproved) {
                SavingTransactionService::recalculateUserTransactions($this->withdrawal_user_id, $this->withdrawal_savings_id);
            }

            DB::commit();
            $this->closeWithdrawalModal();
            $this->dispatch('notify', 'Pencairan berhasil dicatat.');
        } catch (\Exception $e) {
            DB::rollBack();
            $this->addError('withdrawal_user_id', 'Gagal memproses pencairan: ' . $e->getMessage());
        }
    }

    /* =========================================================================
     * WITHDRAWAL REQUESTS LIFECYCLE ACTIONS (PENDING -> ACCEPTED -> PAID / REJECTED)
     * ========================================================================= */

    private function authorizeWithdrawalAction(SavingWithdrawal $withdrawal): void
    {
        $currentUser = Auth::user();
        if (!$currentUser) {
            abort(403, 'Akses Ditolak: Anda harus login.');
        }

        if ($currentUser->isSuperadmin) {
            abort(403, 'Akses Ditolak: Role Superadmin tidak memiliki akses ke fitur Syirkah.');
        }

        // Syirkah, Owner, Payroll have global access
        if ($currentUser->isSyirkah || $currentUser->isOwner || $currentUser->isPayroll) {
            return;
        }

        // Division Admin can only manage employees in their division
        if ($currentUser->group === 'admin') {
            if (!$currentUser->hasDivisionAccess($withdrawal->user?->division_id)) {
                abort(403, 'Akses Ditolak: Anda hanya berwenang memproses pengajuan karyawan di divisi Anda.');
            }
            return;
        }

        abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk memproses pengajuan ini.');
    }

    public function approveWithdrawal($withdrawalId)
    {
        $withdrawal = SavingWithdrawal::with('user')->findOrFail($withdrawalId);
        $this->authorizeWithdrawalAction($withdrawal);

        try {
            SavingTransactionService::approveWithdrawalRequest($withdrawalId, Auth::id());
            $this->dispatch('notify', 'Pengajuan penarikan syirkah berhasil disetujui (ACCEPTED) dan diteruskan ke Owner.');
        } catch (\Exception $e) {
            $this->dispatch('notify', 'Gagal menyetujui pengajuan: ' . $e->getMessage());
        }
    }

    public function openOwnerApproveModal($withdrawalId)
    {
        $withdrawal = SavingWithdrawal::with(['user.division', 'user.paymentMethod', 'masterSaving'])->findOrFail($withdrawalId);
        $this->authorizeWithdrawalAction($withdrawal);

        $this->selectedOwnerWithdrawal = $withdrawal;
        $this->ownerApproveWithdrawalId = $withdrawalId;
        $this->ownerApprovedAmount = $withdrawal->approved_total_amount !== null ? $withdrawal->approved_total_amount : $withdrawal->total_amount;
        $this->ownerApproveNote = $withdrawal->owner_note ?: '';
        $this->ownerApproveModalOpen = true;
    }

    public function closeOwnerApproveModal()
    {
        $this->ownerApproveModalOpen = false;
        $this->ownerApproveWithdrawalId = null;
        $this->ownerApprovedAmount = 0;
        $this->ownerApproveNote = '';
        $this->selectedOwnerWithdrawal = null;
    }

    public function submitOwnerApprove()
    {
        if (!$this->ownerApproveWithdrawalId) return;

        $withdrawal = SavingWithdrawal::with('user')->findOrFail($this->ownerApproveWithdrawalId);
        $this->authorizeWithdrawalAction($withdrawal);

        $nominal = (float) $this->ownerApprovedAmount;
        if ($nominal <= 0) {
            $this->dispatch('notify', 'Nominal yang disetujui harus lebih dari 0.');
            return;
        }

        if ($nominal > $withdrawal->total_amount) {
            $nominal = (float) $withdrawal->total_amount;
        }

        try {
            SavingTransactionService::approveByOwnerWithdrawalRequest(
                $this->ownerApproveWithdrawalId,
                Auth::id(),
                $nominal,
                $this->ownerApproveNote ?: 'Disetujui oleh Owner'
            );
            $this->closeOwnerApproveModal();
            $this->dispatch('notify', 'Pengajuan berhasil disetujui Owner (APPROVED), masuk ke antrean pembayaran, dan diproses ke Bot Transfer.');
        } catch (\Exception $e) {
            $this->dispatch('notify', 'Gagal menyimpan persetujuan Owner: ' . $e->getMessage());
        }
    }

    public function processBotTransferQueue(): void
    {
        $user = Auth::user();
        if (!$user || ($user->group !== 'owner' && !$user->isOwner && $user->group !== 'superadmin')) {
            $this->dispatch('notify', 'Akses ditolak: Hanya Owner/Superadmin yang berwenang memproses antrean transfer.');
            return;
        }

        try {
            $results = \App\Services\SyirkahTransferService::processPaymentQueue(isTest: false);
            $this->dispatch('notify', "Antrean transfer syirkah diproses: Ditemukan {$results['total_found']}, {$results['processed']} diproses, {$results['success']} sukses, {$results['failed']} gagal/retry.");
        } catch (\Throwable $e) {
            $this->dispatch('notify', 'Gagal memproses antrean transfer: ' . $e->getMessage());
        }
    }

    public function openTransferDeliveryModal($withdrawalId): void
    {
        $withdrawal = SavingWithdrawal::with(['user.division', 'user.paymentMethod', 'ownerApprover', 'transferDelivery'])->findOrFail($withdrawalId);
        $this->selectedWithdrawalForDelivery = $withdrawal;

        $delivery = $withdrawal->transferDelivery;
        $this->selectedTransferDeliveryData = $delivery ? [
            'id' => $delivery->id,
            'id_pengajuan' => $delivery->id_pengajuan,
            'status' => $delivery->delivery_status,
            'http_status' => $delivery->last_http_status,
            'id_ledger' => $delivery->id_ledger,
            'status_ledger' => $delivery->status_ledger,
            'retry_count' => $delivery->retry_count,
            'next_retry_at' => $delivery->next_retry_at?->format('d M Y, H:i:s'),
            'last_attempt_at' => $delivery->last_attempt_at?->format('d M Y, H:i:s'),
            'sent_at' => $delivery->sent_at?->format('d M Y, H:i:s'),
            'error' => $delivery->last_error_message,
            'payload' => $delivery->payload,
            'response' => $delivery->response_body,
        ] : null;

        $this->transferDeliveryModalOpen = true;
    }

    public function closeTransferDeliveryModal(): void
    {
        $this->transferDeliveryModalOpen = false;
        $this->selectedWithdrawalForDelivery = null;
        $this->selectedTransferDeliveryData = null;
    }

    public function sendSingleToBotTransfer($withdrawalId, bool $isTest = false): void
    {
        $user = Auth::user();
        if (!$user || ($user->group !== 'owner' && !$user->isOwner && $user->group !== 'superadmin')) {
            $this->dispatch('notify', 'Akses ditolak: Hanya Owner atau Superadmin yang berwenang mengirim ke Bot Transfer.');
            return;
        }

        $withdrawal = SavingWithdrawal::with(['user.paymentMethod', 'ownerApprover'])->findOrFail($withdrawalId);

        try {
            // Note: In test mode, use nominal 10.000 so n8n validator (>= 10000) does not reject
            $testNominal = $isTest ? 10000 : null;
            $testNote = $isTest ? 'TESTING SAJA: Uji integrasi Syirkah' : null;

            $delivery = \App\Services\SyirkahTransferService::send(
                $withdrawal,
                isTest: $isTest,
                testNominal: $testNominal,
                testNote: $testNote,
                actor: $user
            );

            if ($delivery->isSuccessful()) {
                $this->dispatch('notify', "Berhasil dikirim ke Bot Transfer Pak Fathi! Status: {$delivery->delivery_status} (Ledger ID: {$delivery->id_ledger})");
            } else {
                $statusMsg = "Status Bot: {$delivery->delivery_status} (HTTP " . ($delivery->last_http_status ?: '-') . ")";
                if ($delivery->last_error_message) {
                    $statusMsg .= ' - ' . substr($delivery->last_error_message, 0, 100);
                }
                $this->dispatch('notify', $statusMsg);
            }

            // Refresh modal if opened
            if ($this->transferDeliveryModalOpen && $this->selectedWithdrawalForDelivery?->id === $withdrawalId) {
                $this->openTransferDeliveryModal($withdrawalId);
            }
        } catch (\Throwable $e) {
            $this->dispatch('notify', 'Gagal memproses kirim bot: ' . $e->getMessage());
        }
    }

    public function testBotTransferSingle($withdrawalId): void
    {
        $this->sendSingleToBotTransfer($withdrawalId, isTest: true);
    }

    public function openRejectWithdrawalModal($withdrawalId)
    {
        $withdrawal = SavingWithdrawal::with('user')->findOrFail($withdrawalId);
        $this->authorizeWithdrawalAction($withdrawal);

        $this->rejectWithdrawalId = $withdrawalId;
        $this->withdrawalRejectionReason = '';
        $this->rejectWithdrawalModalOpen = true;
    }

    public function closeRejectWithdrawalModal()
    {
        $this->rejectWithdrawalModalOpen = false;
        $this->rejectWithdrawalId = null;
        $this->withdrawalRejectionReason = '';
    }

    public function submitRejectWithdrawal()
    {
        if (!$this->rejectWithdrawalId) return;

        $withdrawal = SavingWithdrawal::with('user')->findOrFail($this->rejectWithdrawalId);
        $this->authorizeWithdrawalAction($withdrawal);

        try {
            SavingTransactionService::rejectWithdrawalRequest(
                $this->rejectWithdrawalId,
                Auth::id(),
                $this->withdrawalRejectionReason ?: 'Ditolak oleh Admin/Atasan'
            );
            $this->closeRejectWithdrawalModal();
            $this->dispatch('notify', 'Pengajuan penarikan syirkah berhasil ditolak (REJECTED).');
        } catch (\Exception $e) {
            $this->dispatch('notify', 'Gagal menolak pengajuan: ' . $e->getMessage());
        }
    }

    public function openPayWithdrawalModal($withdrawalId)
    {
        $this->resetErrorBag();
        $withdrawal = SavingWithdrawal::with(['user.division', 'user.paymentMethod', 'masterSaving'])->findOrFail($withdrawalId);
        $this->authorizeWithdrawalAction($withdrawal);

        $this->payingWithdrawalId = $withdrawalId;
        $this->payingWithdrawal = $withdrawal;
        $this->paymentProof = null;
        $this->paymentNote = '';
        $this->payWithdrawalModalOpen = true;
    }

    public function closePayWithdrawalModal()
    {
        $this->payWithdrawalModalOpen = false;
        $this->payingWithdrawalId = null;
        $this->payingWithdrawal = null;
        $this->paymentProof = null;
        $this->paymentNote = '';
        $this->resetErrorBag();
    }

    public function submitPayWithdrawal()
    {
        if (!$this->payingWithdrawalId) return;

        $withdrawal = SavingWithdrawal::with('user')->findOrFail($this->payingWithdrawalId);
        $this->authorizeWithdrawalAction($withdrawal);

        $this->validate([
            'paymentProof' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ], [
            'paymentProof.mimes' => 'Format file bukti transfer harus berupa JPG, PNG, WEBP, atau PDF.',
            'paymentProof.max' => 'Ukuran file bukti transfer tidak boleh melebihi 5MB.',
        ]);

        try {
            $proofPath = null;
            if ($this->paymentProof) {
                $proofPath = $this->paymentProof->store('syirkah/proofs', 'public');
            }

            SavingTransactionService::markAsPaidWithdrawalRequest(
                $this->payingWithdrawalId,
                Auth::id(),
                $proofPath
            );

            $this->closePayWithdrawalModal();
            $this->dispatch('notify', 'Pengajuan penarikan berhasil dibayarkan (PAID) dan bukti transfer berhasil disimpan.');
        } catch (\Exception $e) {
            $this->dispatch('notify', 'Gagal memproses pembayaran: ' . $e->getMessage());
        }
    }

    public function markAsPaidWithdrawal($withdrawalId)
    {
        $this->openPayWithdrawalModal($withdrawalId);
    }

    public function viewProof($url)
    {
        $this->selectedProofUrl = $url;
        $this->isProofModalOpen = true;
    }

    public function closeProofModal()
    {
        $this->isProofModalOpen = false;
        $this->selectedProofUrl = null;
    }

    public function openUploadProofModal($id, $type = 'withdrawal')
    {
        $this->proofTargetType = $type;
        $this->proofTargetId = $id;

        if ($type === 'withdrawal') {
            $this->proofTargetModel = SavingWithdrawal::with(['user.division', 'masterSaving'])->findOrFail($id);
        } else {
            $this->proofTargetModel = SavingTransaction::with(['user.division', 'masterSaving', 'savingWithdrawal'])->findOrFail($id);
        }

        $this->newTransferProof = null;
        $this->isUploadProofModalOpen = true;
    }

    public function closeUploadProofModal()
    {
        $this->isUploadProofModalOpen = false;
        $this->proofTargetId = null;
        $this->proofTargetModel = null;
        $this->newTransferProof = null;
        $this->resetValidation('newTransferProof');
    }

    public function saveTransferProof()
    {
        if (!$this->proofTargetId) return;

        $this->validate([
            'newTransferProof' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ], [
            'newTransferProof.required' => 'Pilih file bukti transfer terlebih dahulu.',
            'newTransferProof.mimes' => 'Format file bukti transfer harus berupa JPG, PNG, WEBP, atau PDF.',
            'newTransferProof.max' => 'Ukuran file bukti transfer tidak boleh melebihi 5MB.',
        ]);

        try {
            SavingTransactionService::updateTransferProof(
                $this->proofTargetType,
                $this->proofTargetId,
                $this->newTransferProof
            );

            // If detail withdrawal modal is currently open, refresh it
            if ($this->detailWithdrawalModalOpen && $this->selectedWithdrawal && $this->selectedWithdrawal->id == $this->proofTargetId) {
                $this->selectedWithdrawal = $this->selectedWithdrawal->fresh();
            }

            $this->closeUploadProofModal();
            $this->dispatch('notify', 'Bukti transfer berhasil disimpan dan file lama telah dibersihkan.');
        } catch (\Exception $e) {
            $this->dispatch('notify', 'Gagal memperbarui bukti transfer: ' . $e->getMessage());
        }
    }

    public function deleteTransferProof()
    {
        if (!$this->proofTargetId) return;

        try {
            SavingTransactionService::deleteTransferProof(
                $this->proofTargetType,
                $this->proofTargetId
            );

            // If detail withdrawal modal is currently open, refresh it
            if ($this->detailWithdrawalModalOpen && $this->selectedWithdrawal && $this->selectedWithdrawal->id == $this->proofTargetId) {
                $this->selectedWithdrawal = $this->selectedWithdrawal->fresh();
            }

            $this->closeUploadProofModal();
            $this->dispatch('notify', 'Bukti transfer berhasil dihapus dari sistem.');
        } catch (\Exception $e) {
            $this->dispatch('notify', 'Gagal menghapus bukti transfer: ' . $e->getMessage());
        }
    }

    public function openDetailWithdrawalModal($withdrawalId)
    {
        $this->selectedWithdrawal = SavingWithdrawal::with([
            'user.division',
            'masterSaving',
            'approver',
            'payer',
            'savingTransaction'
        ])->find($withdrawalId);

        if ($this->selectedWithdrawal) {
            $this->detailWithdrawalModalOpen = true;
        }
    }

    public function closeDetailWithdrawalModal()
    {
        $this->detailWithdrawalModalOpen = false;
        $this->selectedWithdrawal = null;
    }

    public function deleteWithdrawal($withdrawalId)
    {
        if (!Auth::user()?->isSyirkah && !Auth::user()?->isOwner) {
            abort(403, 'Akses Ditolak: Hanya Syirkah / Owner yang berhak menghapus data pengajuan.');
        }

        SavingTransactionService::deleteWithdrawalRequest($withdrawalId);
        $this->dispatch('notify', 'Data pengajuan penarikan berhasil dihapus.');
    }

    private function buildMomTrend(float $current, float $previous, string $refLabel, string $prevLabel): array
    {
        $diff = $current - $previous;
        $absDiff = abs($diff);
        $isUp = $diff > 0.009;
        $isDown = $diff < -0.009;
        $direction = $isUp ? 'up' : ($isDown ? 'down' : 'flat');

        if (abs($previous) > 0.009) {
            $percent = ($diff / abs($previous)) * 100;
            $percentText = ($percent > 0 ? '+' : '') . number_format($percent, 1, ',', '.') . '%';
        } elseif ($isUp) {
            $percentText = '+100%';
        } elseif ($isDown) {
            $percentText = '-100%';
        } else {
            $percentText = '0%';
        }

        return [
            'current' => $current,
            'previous' => $previous,
            'diff' => $diff,
            'abs_diff' => $absDiff,
            'direction' => $direction,
            'is_up' => $isUp,
            'is_down' => $isDown,
            'percent_text' => $percentText,
            'ref_label' => $refLabel,
            'prev_label' => $prevLabel,
        ];
    }

    private function buildScopedBaseTransactionsQuery()
    {
        $query = SavingTransaction::whereHas('user', fn($q) => $q->onlyEmployee());
        $query = $this->applyDivisionScope($query, 'user');

        if ($this->search) {
            $search = $this->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($subQ) use ($search) {
                    $subQ->where('name', 'like', '%' . $search . '%')
                         ->orWhere('nip', 'like', '%' . $search . '%');
                })
                ->orWhereHas('masterSaving', function ($subQ) use ($search) {
                    $subQ->where('savings_name', 'like', '%' . $search . '%');
                });
            });
        }

        if ($this->division) {
            $query->whereHas('user', function ($q) {
                $q->where('division_id', $this->division);
            });
        }

        return $query;
    }

    private function computeSyirkahLoanCashflowStats(string $refMonthYm, string $prevMonthYm, string $refMonthLabel, string $prevMonthLabel): array
    {
        $loansQuery = Loan::involvingSyirkah()
            ->with(['installments.payroll', 'installments.savingTransaction', 'disbursementSavingTransaction'])
            ->whereHas('user', fn($q) => $q->onlyEmployee())
            ->whereIn('status', ['approved', 'active', 'paid_off']);

        $loansQuery = $this->applyDivisionScope($loansQuery, 'user');

        if ($this->search) {
            $search = $this->search;
            $loansQuery->where(function ($q) use ($search) {
                $q->whereHas('user', function ($subQ) use ($search) {
                    $subQ->where('name', 'like', '%' . $search . '%')
                         ->orWhere('nip', 'like', '%' . $search . '%');
                })->orWhere('description', 'like', '%' . $search . '%');
            });
        }

        if ($this->division) {
            $loansQuery->whereHas('user', fn($q) => $q->where('division_id', $this->division));
        }

        $loans = $loansQuery->get();

        $allDisbursed = 0.0;
        $allPaid = 0.0;
        $allOutstanding = 0.0;
        $allPaidCount = 0;
        $allDisbursedCount = 0;

        $refOutstanding = 0.0;
        $prevOutstanding = 0.0;

        $refMonthDisbursed = 0.0;
        $prevMonthDisbursed = 0.0;
        $refMonthDisbursedCount = 0;

        $refMonthPaid = 0.0;
        $prevMonthPaid = 0.0;
        $refMonthPaidCount = 0;

        $relevantLoansCount = 0;
        $activeLoansCount = 0;
        $paidOffLoansCount = 0;

        foreach ($loans as $loan) {
            $loanAmount = (float) $loan->loan_amount;
            $loanPeriod = $loan->disbursementSavingTransaction?->effective_period_month
                ?: (($loan->approval_date ?? $loan->created_at)?->format('Y-m') ?? $refMonthYm);

            $paidItems = [];
            $sumPaidInstallments = 0.0;

            foreach ($loan->installments->where('status', 'paid') as $inst) {
                $amt = (float) $inst->amount_paid;
                $instPeriod = $inst->payroll?->period_month
                    ?: ($inst->savingTransaction?->effective_period_month ?: ($inst->created_at?->format('Y-m') ?? $loanPeriod));

                $paidItems[] = [
                    'amount' => $amt,
                    'period' => $instPeriod,
                ];
                $sumPaidInstallments += $amt;
            }

            // Safeguard for legacy paid_off loans settled without matching installment rows
            if ($loan->status === 'paid_off' && (float) $loan->remaining_balance <= 0.009 && ($loanAmount - $sumPaidInstallments) > 0.01) {
                $paidItems[] = [
                    'amount' => $loanAmount - $sumPaidInstallments,
                    'period' => ($loan->approval_date ?? $loan->updated_at ?? $loan->created_at)?->format('Y-m') ?? $loanPeriod,
                ];
            }

            $loanPaidAll = 0.0;
            $loanPaidUpToRef = 0.0;
            $loanPaidUpToPrev = 0.0;

            foreach ($paidItems as $item) {
                $amt = $item['amount'];
                $p = $item['period'];

                $loanPaidAll += $amt;
                $allPaidCount++;

                if ($p <= $refMonthYm) {
                    $loanPaidUpToRef += $amt;
                }
                if ($p <= $prevMonthYm) {
                    $loanPaidUpToPrev += $amt;
                }
                if ($p === $refMonthYm) {
                    $refMonthPaid += $amt;
                    $refMonthPaidCount++;
                }
                if ($p === $prevMonthYm) {
                    $prevMonthPaid += $amt;
                }
            }

            $cappedAllPaid = min($loanAmount, $loanPaidAll);
            $allDisbursed += $loanAmount;
            $allPaid += $cappedAllPaid;
            $allOutstanding += max(0.0, $loanAmount - $cappedAllPaid);
            $allDisbursedCount++;

            if ($loanPeriod === $refMonthYm) {
                $refMonthDisbursed += $loanAmount;
                $refMonthDisbursedCount++;
            }
            if ($loanPeriod === $prevMonthYm) {
                $prevMonthDisbursed += $loanAmount;
            }

            if ($loanPeriod <= $refMonthYm) {
                $loanRemAtRef = max(0.0, $loanAmount - min($loanAmount, $loanPaidUpToRef));
                $refOutstanding += $loanRemAtRef;
            }
            if ($loanPeriod <= $prevMonthYm) {
                $prevOutstanding += max(0.0, $loanAmount - min($loanAmount, $loanPaidUpToPrev));
            }

            if ($this->month) {
                if ($loanPeriod <= $refMonthYm) {
                    $relevantLoansCount++;
                    $loanRemAtRef = max(0.0, $loanAmount - min($loanAmount, $loanPaidUpToRef));
                    if ($loanRemAtRef > 0.009) {
                        $activeLoansCount++;
                    } else {
                        $paidOffLoansCount++;
                    }
                }
            } else {
                $relevantLoansCount++;
                if (max(0.0, $loanAmount - $cappedAllPaid) > 0.009) {
                    $activeLoansCount++;
                } else {
                    $paidOffLoansCount++;
                }
            }
        }

        return [
            'outstanding_display' => $this->month ? $refOutstanding : $allOutstanding,
            'paid_display' => $this->month ? $refMonthPaid : $allPaid,
            'disbursed_display' => $this->month ? $refMonthDisbursed : $allDisbursed,
            'all_outstanding' => $allOutstanding,
            'all_paid' => $allPaid,
            'all_disbursed' => $allDisbursed,
            'paid_count' => $this->month ? $refMonthPaidCount : $allPaidCount,
            'disbursed_count' => $this->month ? $refMonthDisbursedCount : $allDisbursedCount,
            'total_loans_count' => $relevantLoansCount,
            'active_count' => $activeLoansCount,
            'paid_off_count' => $paidOffLoansCount,
            'outstanding_mom' => $this->buildMomTrend($refOutstanding, $prevOutstanding, $refMonthLabel, $prevMonthLabel),
            'paid_mom' => $this->buildMomTrend($refMonthPaid, $prevMonthPaid, $refMonthLabel, $prevMonthLabel),
            'disbursed_mom' => $this->buildMomTrend($refMonthDisbursed, $prevMonthDisbursed, $refMonthLabel, $prevMonthLabel),
        ];
    }

    /* =========================================================================
     * QUERIES & DATA RENDERING
     * ========================================================================= */

    private function applyDivisionScope($query, ?string $userRelation = 'user')
    {
        $currentUser = Auth::user();
        if ($currentUser && $currentUser->group === 'admin' && !$currentUser->isSuperadmin && !$currentUser->isSyirkah && !$currentUser->isOwner && !$currentUser->isPayroll) {
            $accessibleIds = $currentUser->getAccessibleDivisionIds();
            if ($userRelation === null) {
                $query->whereIn('division_id', $accessibleIds);
            } else {
                $query->whereHas($userRelation, function($q) use ($accessibleIds) {
                    $q->whereIn('division_id', $accessibleIds);
                });
            }
        }
        return $query;
    }

    private function buildTransactionsQuery()
    {
        $query = SavingTransaction::with(['user.division', 'masterSaving', 'approver', 'savingWithdrawal'])
            ->whereHas('user', function($q) {
                $q->onlyEmployee();
            });

        $query = $this->applyDivisionScope($query, 'user');

        if ($this->search) {
            $query->where(function($q) {
                $q->whereHas('user', function($subQ) {
                    $subQ->where('name', 'like', '%' . $this->search . '%')
                         ->orWhere('nip', 'like', '%' . $this->search . '%');
                })
                ->orWhereHas('masterSaving', function($subQ) {
                    $subQ->where('savings_name', 'like', '%' . $this->search . '%');
                });
            });
        }

        if ($this->month) {
            try {
                $date = Carbon::parse($this->month);
                $query->forEffectiveMonth($date->format('Y-m'));
            } catch (\Exception $e) {}
        }

        if ($this->type) {
            $query->where('transaction_type', $this->type);
        }

        if ($this->statusFilter) {
            $query->where('status', $this->statusFilter);
        }

        if ($this->division) {
            $query->whereHas('user', function($q) {
                $q->where('division_id', $this->division);
            });
        }

        return $query;
    }

    private function buildWithdrawalsQuery()
    {
        $query = SavingWithdrawal::with(['user.division', 'user.paymentMethod', 'masterSaving', 'approver', 'ownerApprover', 'payer', 'savingTransaction', 'transferDelivery'])
            ->whereHas('user', function($q) {
                $q->onlyEmployee();
            });

        $query = $this->applyDivisionScope($query, 'user');

        if ($this->withdrawalSearch) {
            $query->where(function($q) {
                $q->whereHas('user', function($subQ) {
                    $subQ->where('name', 'like', '%' . $this->withdrawalSearch . '%')
                         ->orWhere('nip', 'like', '%' . $this->withdrawalSearch . '%');
                })
                ->orWhere('reason', 'like', '%' . $this->withdrawalSearch . '%');
            });
        }

        if ($this->withdrawalMonth) {
            try {
                $date = Carbon::parse($this->withdrawalMonth);
                $query->whereYear('created_at', $date->year)
                      ->whereMonth('created_at', $date->month);
            } catch (\Exception $e) {}
        }

        if ($this->withdrawalStatusFilter) {
            $query->where('status', $this->withdrawalStatusFilter);
        }

        if ($this->withdrawalDivision) {
            $query->whereHas('user', function($q) {
                $q->where('division_id', $this->withdrawalDivision);
            });
        }

        return $query;
    }

    public function render()
    {
        $currentUser = Auth::user();
        $isDivisionScoped = ($currentUser && $currentUser->group === 'admin' && !$currentUser->isSuperadmin && !$currentUser->isSyirkah && !$currentUser->isOwner && !$currentUser->isPayroll);
        $adminDivisionName = $isDivisionScoped ? ($currentUser->hasMultipleDivisions() ? $currentUser->getAccessibleDivisions()->pluck('name')->implode(', ') : ($currentUser->division?->name ?? 'Divisi Anda')) : null;

        // 1. Transactions List
        $transactionsQuery = $this->buildTransactionsQuery();
        $transactions = $transactionsQuery->latest()->paginate(15, ['*'], 'transactionsPage');

        // 2. Withdrawals List
        $withdrawalsQuery = $this->buildWithdrawalsQuery();
        $withdrawals = $withdrawalsQuery->latest()->paginate(15, ['*'], 'withdrawalsPage');

        $usersQuery = User::onlyWorkingEmployee()->orderBy('name');
        $usersQuery = $this->applyDivisionScope($usersQuery, null);
        $users = $usersQuery->get();

        $savingsList = Saving::orderBy('savings_name')->get();

        $divisionsListQuery = Division::orderBy('name');
        if ($isDivisionScoped) {
            $divisionsListQuery->whereIn('id', $currentUser->getAccessibleDivisionIds());
        }
        $divisionsList = $divisionsListQuery->get();

        // 3. Transactions Metrics (Fully scoped and respecting all filters: month, type, statusFilter, division, search)
        $txStatsQuery = $this->buildTransactionsQuery();
        $filteredTransactionsCount = (clone $txStatsQuery)->count();

        $isBalanceMode = ($this->type === '' && in_array($this->statusFilter, ['', 'approved'], true));

        // Reference Month & Previous Month for Saldo Akhir (Ending Balance) MoM Comparison
        $refMonthDate = Carbon::now()->startOfMonth();
        if ($this->month) {
            try {
                $refMonthDate = Carbon::parse($this->month)->startOfMonth();
            } catch (\Exception $e) {}
        }
        $refMonthEnd = $refMonthDate->copy()->endOfMonth();
        $prevMonthDate = $refMonthDate->copy()->subMonthNoOverflow();
        $prevMonthEnd = $prevMonthDate->copy()->endOfMonth();
        $refMonthLabel = $refMonthDate->copy()->locale('id')->translatedFormat('M Y');
        $prevMonthLabel = $prevMonthDate->copy()->locale('id')->translatedFormat('M Y');

        $scopedBaseQuery = $this->buildScopedBaseTransactionsQuery();
        $refMonthYm = $refMonthDate->format('Y-m');
        $prevMonthYm = $prevMonthDate->format('Y-m');
        $refStartStr = $refMonthDate->copy()->startOfMonth()->format('Y-m-d H:i:s');
        $refEndStr = $refMonthEnd->format('Y-m-d H:i:s');
        $prevStartStr = $prevMonthDate->copy()->startOfMonth()->format('Y-m-d H:i:s');
        $prevEndStr = $prevMonthEnd->format('Y-m-d H:i:s');

        $hasPeriodCol = SavingTransaction::hasPeriodMonthColumn();
        $refUpToSql = $hasPeriodCol
            ? "((period_month IS NOT NULL AND period_month <= ?) OR (period_month IS NULL AND created_at <= ?))"
            : "created_at <= ?";
        $refInSql = $hasPeriodCol
            ? "(period_month = ? OR (period_month IS NULL AND created_at BETWEEN ? AND ?))"
            : "created_at BETWEEN ? AND ?";

        $balanceBindings = $hasPeriodCol ? [
            $refMonthYm, $refEndStr, $refMonthYm, $refEndStr,
            $refMonthYm, $refEndStr, $refMonthYm, $refEndStr,
            $prevMonthYm, $prevEndStr, $prevMonthYm, $prevEndStr,
            $prevMonthYm, $prevEndStr, $prevMonthYm, $prevEndStr,
            $refMonthYm, $refStartStr, $refEndStr, $refMonthYm, $refStartStr, $refEndStr,
            $refMonthYm, $refStartStr, $refEndStr, $refMonthYm, $refStartStr, $refEndStr,
            $prevMonthYm, $prevStartStr, $prevEndStr, $prevMonthYm, $prevStartStr, $prevEndStr,
            $prevMonthYm, $prevStartStr, $prevEndStr, $prevMonthYm, $prevStartStr, $prevEndStr,
        ] : [
            $refEndStr, $refEndStr, $refEndStr, $refEndStr,
            $prevEndStr, $prevEndStr, $prevEndStr, $prevEndStr,
            $refStartStr, $refEndStr, $refStartStr, $refEndStr,
            $refStartStr, $refEndStr, $refStartStr, $refEndStr,
            $prevStartStr, $prevEndStr, $prevStartStr, $prevEndStr,
            $prevStartStr, $prevEndStr, $prevStartStr, $prevEndStr,
        ];

        $balanceAgg = (clone $scopedBaseQuery)
            ->where('status', 'approved')
            ->selectRaw("
                SUM(CASE WHEN transaction_type = 'deposit' THEN mandatory_amount ELSE 0 END) as all_dep_man,
                SUM(CASE WHEN transaction_type = 'withdrawal' THEN mandatory_amount ELSE 0 END) as all_wd_man,
                SUM(CASE WHEN transaction_type = 'deposit' THEN secondary_amount ELSE 0 END) as all_dep_sec,
                SUM(CASE WHEN transaction_type = 'withdrawal' THEN secondary_amount ELSE 0 END) as all_wd_sec,
                SUM(CASE WHEN {$refUpToSql} AND transaction_type = 'deposit' THEN mandatory_amount ELSE 0 END) as ref_dep_man,
                SUM(CASE WHEN {$refUpToSql} AND transaction_type = 'withdrawal' THEN mandatory_amount ELSE 0 END) as ref_wd_man,
                SUM(CASE WHEN {$refUpToSql} AND transaction_type = 'deposit' THEN secondary_amount ELSE 0 END) as ref_dep_sec,
                SUM(CASE WHEN {$refUpToSql} AND transaction_type = 'withdrawal' THEN secondary_amount ELSE 0 END) as ref_wd_sec,
                SUM(CASE WHEN {$refUpToSql} AND transaction_type = 'deposit' THEN mandatory_amount ELSE 0 END) as prev_dep_man,
                SUM(CASE WHEN {$refUpToSql} AND transaction_type = 'withdrawal' THEN mandatory_amount ELSE 0 END) as prev_wd_man,
                SUM(CASE WHEN {$refUpToSql} AND transaction_type = 'deposit' THEN secondary_amount ELSE 0 END) as prev_dep_sec,
                SUM(CASE WHEN {$refUpToSql} AND transaction_type = 'withdrawal' THEN secondary_amount ELSE 0 END) as prev_wd_sec,
                SUM(CASE WHEN {$refInSql} AND transaction_type = 'deposit' THEN mandatory_amount ELSE 0 END) as ref_in_man,
                SUM(CASE WHEN {$refInSql} AND transaction_type = 'withdrawal' THEN mandatory_amount ELSE 0 END) as ref_out_man,
                SUM(CASE WHEN {$refInSql} AND transaction_type = 'deposit' THEN secondary_amount ELSE 0 END) as ref_in_sec,
                SUM(CASE WHEN {$refInSql} AND transaction_type = 'withdrawal' THEN secondary_amount ELSE 0 END) as ref_out_sec,
                SUM(CASE WHEN {$refInSql} AND transaction_type = 'deposit' THEN mandatory_amount ELSE 0 END) as prev_in_man,
                SUM(CASE WHEN {$refInSql} AND transaction_type = 'withdrawal' THEN mandatory_amount ELSE 0 END) as prev_out_man,
                SUM(CASE WHEN {$refInSql} AND transaction_type = 'deposit' THEN secondary_amount ELSE 0 END) as prev_in_sec,
                SUM(CASE WHEN {$refInSql} AND transaction_type = 'withdrawal' THEN secondary_amount ELSE 0 END) as prev_out_sec
            ", $balanceBindings)
            ->first();

        $allWajib = max(0.0, (float) ($balanceAgg->all_dep_man ?? 0) - (float) ($balanceAgg->all_wd_man ?? 0));
        $allSukarela = max(0.0, (float) ($balanceAgg->all_dep_sec ?? 0) - (float) ($balanceAgg->all_wd_sec ?? 0));

        $refWajib = max(0.0, (float) ($balanceAgg->ref_dep_man ?? 0) - (float) ($balanceAgg->ref_wd_man ?? 0));
        $refSukarela = max(0.0, (float) ($balanceAgg->ref_dep_sec ?? 0) - (float) ($balanceAgg->ref_wd_sec ?? 0));
        $refTotalSaldo = $refWajib + $refSukarela;

        $prevWajib = max(0.0, (float) ($balanceAgg->prev_dep_man ?? 0) - (float) ($balanceAgg->prev_wd_man ?? 0));
        $prevSukarela = max(0.0, (float) ($balanceAgg->prev_dep_sec ?? 0) - (float) ($balanceAgg->prev_wd_sec ?? 0));
        $prevTotalSaldo = $prevWajib + $prevSukarela;

        // Monthly inflow / outflow MoM trends (Reference Month vs Previous Month)
        $refInMan = (float) ($balanceAgg->ref_in_man ?? 0);
        $prevInMan = (float) ($balanceAgg->prev_in_man ?? 0);
        $refOutMan = (float) ($balanceAgg->ref_out_man ?? 0);
        $prevOutMan = (float) ($balanceAgg->prev_out_man ?? 0);

        $refInSec = (float) ($balanceAgg->ref_in_sec ?? 0);
        $prevInSec = (float) ($balanceAgg->prev_in_sec ?? 0);
        $refOutSec = (float) ($balanceAgg->ref_out_sec ?? 0);
        $prevOutSec = (float) ($balanceAgg->prev_out_sec ?? 0);

        $refInTotal = $refInMan + $refInSec;
        $prevInTotal = $prevInMan + $prevInSec;
        $refOutTotal = $refOutMan + $refOutSec;
        $prevOutTotal = $prevOutMan + $prevOutSec;

        $wajibInflowMom = $this->buildMomTrend($refInMan, $prevInMan, $refMonthLabel, $prevMonthLabel);
        $wajibOutflowMom = $this->buildMomTrend($refOutMan, $prevOutMan, $refMonthLabel, $prevMonthLabel);
        $sukarelaInflowMom = $this->buildMomTrend($refInSec, $prevInSec, $refMonthLabel, $prevMonthLabel);
        $sukarelaOutflowMom = $this->buildMomTrend($refOutSec, $prevOutSec, $refMonthLabel, $prevMonthLabel);
        $totalInflowMom = $this->buildMomTrend($refInTotal, $prevInTotal, $refMonthLabel, $prevMonthLabel);
        $totalOutflowMom = $this->buildMomTrend($refOutTotal, $prevOutTotal, $refMonthLabel, $prevMonthLabel);
        $netFlowMom = $this->buildMomTrend($refInTotal - $refOutTotal, $prevInTotal - $prevOutTotal, $refMonthLabel, $prevMonthLabel);

        $wajibMom = null;
        $sukarelaMom = null;
        $totalSaldoMom = null;

        // Calculate Wajib, Sukarela, and Total based on current filters
        if ($this->type === 'deposit' || $this->type === 'withdrawal') {
            $totalWajib = (float) (clone $txStatsQuery)->sum('mandatory_amount');
            $totalSukarela = (float) (clone $txStatsQuery)->sum('secondary_amount');
            $totalMutasiAmount = $totalWajib + $totalSukarela;
        } elseif ($this->statusFilter && $this->statusFilter !== 'approved') {
            // When explicitly viewing pending or rejected across all types, sum the exact transaction nominals
            $totalWajib = (float) (clone $txStatsQuery)->sum('mandatory_amount');
            $totalSukarela = (float) (clone $txStatsQuery)->sum('secondary_amount');
            $totalMutasiAmount = $totalWajib + $totalSukarela;
        } else {
            // Balance Monitoring Mode:
            // When month is selected, show cumulative Ending Balance (Saldo Akhir) up to that month;
            // otherwise show current live cumulative Ending Balance across all periods.
            $totalWajib = $this->month ? $refWajib : $allWajib;
            $totalSukarela = $this->month ? $refSukarela : $allSukarela;
            $totalMutasiAmount = $totalWajib + $totalSukarela;

            $wajibMom = $this->buildMomTrend($refWajib, $prevWajib, $refMonthLabel, $prevMonthLabel);
            $sukarelaMom = $this->buildMomTrend($refSukarela, $prevSukarela, $refMonthLabel, $prevMonthLabel);
            $totalSaldoMom = $this->buildMomTrend($refTotalSaldo, $prevTotalSaldo, $refMonthLabel, $prevMonthLabel);
        }

        $loanSyirkah = $this->computeSyirkahLoanCashflowStats($refMonthYm, $prevMonthYm, $refMonthLabel, $prevMonthLabel);

        // Status Breakdown for Transactions (Scoped to month, type, division, search)
        $txFilterWithoutStatus = clone $scopedBaseQuery;

        if ($this->month) {
            try {
                $date = Carbon::parse($this->month);
                $txFilterWithoutStatus->forEffectiveMonth($date->format('Y-m'));
            } catch (\Exception $e) {}
        }

        if ($this->type) {
            $txFilterWithoutStatus->where('transaction_type', $this->type);
        }

        $pendingCount = (clone $txFilterWithoutStatus)->where('status', 'pending')->count();
        $pendingNominal = (float) (clone $txFilterWithoutStatus)->where('status', 'pending')->sum(DB::raw('mandatory_amount + secondary_amount'));
        $approvedCount = (clone $txFilterWithoutStatus)->where('status', 'approved')->count();
        $approvedNominal = (float) (clone $txFilterWithoutStatus)->where('status', 'approved')->sum(DB::raw('mandatory_amount + secondary_amount'));
        $rejectedCount = (clone $txFilterWithoutStatus)->where('status', 'rejected')->count();
        $rejectedNominal = (float) (clone $txFilterWithoutStatus)->where('status', 'rejected')->sum(DB::raw('mandatory_amount + secondary_amount'));
        $withdrawalTxCount = (clone $txFilterWithoutStatus)->where('transaction_type', 'withdrawal')->count();

        // Debit (Keluar) & Credit (Masuk) metrics for currently active filter
        $creditQuery = (clone $txStatsQuery)->where('transaction_type', 'deposit');
        $debitQuery = (clone $txStatsQuery)->where('transaction_type', 'withdrawal');

        if (!$this->statusFilter) {
            $totalCredit = (float) (clone $creditQuery)->where('status', 'approved')->sum(DB::raw('mandatory_amount + secondary_amount'));
            $creditCount = (clone $creditQuery)->where('status', 'approved')->count();

            $totalDebit = (float) (clone $debitQuery)->where('status', 'approved')->sum(DB::raw('mandatory_amount + secondary_amount'));
            $debitCount = (clone $debitQuery)->where('status', 'approved')->count();

            $wajibCredit = (float) (clone $creditQuery)->where('status', 'approved')->sum('mandatory_amount');
            $wajibDebit = (float) (clone $debitQuery)->where('status', 'approved')->sum('mandatory_amount');

            $sukarelaCredit = (float) (clone $creditQuery)->where('status', 'approved')->sum('secondary_amount');
            $sukarelaDebit = (float) (clone $debitQuery)->where('status', 'approved')->sum('secondary_amount');
        } else {
            $totalCredit = (float) (clone $creditQuery)->sum(DB::raw('mandatory_amount + secondary_amount'));
            $creditCount = (clone $creditQuery)->count();

            $totalDebit = (float) (clone $debitQuery)->sum(DB::raw('mandatory_amount + secondary_amount'));
            $debitCount = (clone $debitQuery)->count();

            $wajibCredit = (float) (clone $creditQuery)->sum('mandatory_amount');
            $wajibDebit = (float) (clone $debitQuery)->sum('mandatory_amount');

            $sukarelaCredit = (float) (clone $creditQuery)->sum('secondary_amount');
            $sukarelaDebit = (float) (clone $debitQuery)->sum('secondary_amount');
        }

        // 4. Withdrawals Metrics (Scoped to withdrawalMonth, withdrawalDivision, withdrawalSearch)
        $wdFilterWithoutStatus = SavingWithdrawal::whereHas('user', fn($q) => $q->onlyEmployee());
        $wdFilterWithoutStatus = $this->applyDivisionScope($wdFilterWithoutStatus, 'user');

        if ($this->withdrawalSearch) {
            $wdSearch = $this->withdrawalSearch;
            $wdFilterWithoutStatus->where(function($q) use ($wdSearch) {
                $q->whereHas('user', function($subQ) use ($wdSearch) {
                    $subQ->where('name', 'like', '%' . $wdSearch . '%')
                         ->orWhere('nip', 'like', '%' . $wdSearch . '%');
                })
                ->orWhere('reason', 'like', '%' . $wdSearch . '%');
            });
        }

        if ($this->withdrawalMonth) {
            try {
                $date = Carbon::parse($this->withdrawalMonth);
                $wdFilterWithoutStatus->whereYear('created_at', $date->year)
                      ->whereMonth('created_at', $date->month);
            } catch (\Exception $e) {}
        }

        if ($this->withdrawalDivision) {
            $wdFilterWithoutStatus->whereHas('user', function($q) {
                $q->where('division_id', $this->withdrawalDivision);
            });
        }

        $pendingWithdrawalsCount = (clone $wdFilterWithoutStatus)->where('status', 'pending')->count();
        $pendingWithdrawalsNominal = (float) (clone $wdFilterWithoutStatus)->where('status', 'pending')->sum('total_amount');
        $acceptedWithdrawalsCount = (clone $wdFilterWithoutStatus)->where('status', 'accepted')->count();
        $acceptedWithdrawalsNominal = (float) (clone $wdFilterWithoutStatus)->where('status', 'accepted')->sum('total_amount');
        $approvedWithdrawalsCount = (clone $wdFilterWithoutStatus)->where('status', 'approved')->count();
        $approvedWithdrawalsNominal = (float) (clone $wdFilterWithoutStatus)->where('status', 'approved')->sum('total_amount');
        $paidWithdrawalsCount = (clone $wdFilterWithoutStatus)->where('status', 'paid')->count();
        $paidWithdrawalsNominal = (float) (clone $wdFilterWithoutStatus)->where('status', 'paid')->sum('total_amount');
        $rejectedWithdrawalsCount = (clone $wdFilterWithoutStatus)->where('status', 'rejected')->count();
        $rejectedWithdrawalsNominal = (float) (clone $wdFilterWithoutStatus)->where('status', 'rejected')->sum('total_amount');

        $totalWithdrawalsCount = (clone $wdFilterWithoutStatus)->count();
        $totalWithdrawalsNominal = (float) (clone $wdFilterWithoutStatus)->sum('total_amount');

        // Selected division name for context label
        $selectedDivisionModel = $this->division ? Division::find($this->division) : null;
        $selectedDivisionName = $selectedDivisionModel?->name;
        $selectedWithdrawalDivisionModel = $this->withdrawalDivision ? Division::find($this->withdrawalDivision) : null;
        $selectedWithdrawalDivisionName = $selectedWithdrawalDivisionModel?->name;

        return view('livewire.payroll.saving-transaction-component', [
            'transactions' => $transactions,
            'withdrawals' => $withdrawals,
            'users' => $users,
            'savingsList' => $savingsList,
            'divisionsList' => $divisionsList,
            'totalWajib' => $totalWajib,
            'totalSukarela' => $totalSukarela,
            'totalMutasiAmount' => $totalMutasiAmount,
            'isBalanceMode' => $isBalanceMode,
            'wajibMom' => $wajibMom,
            'sukarelaMom' => $sukarelaMom,
            'totalSaldoMom' => $totalSaldoMom,
            'wajibInflowMom' => $wajibInflowMom,
            'wajibOutflowMom' => $wajibOutflowMom,
            'sukarelaInflowMom' => $sukarelaInflowMom,
            'sukarelaOutflowMom' => $sukarelaOutflowMom,
            'totalInflowMom' => $totalInflowMom,
            'totalOutflowMom' => $totalOutflowMom,
            'netFlowMom' => $netFlowMom,
            'loanSyirkah' => $loanSyirkah,
            'refMonthLabel' => $refMonthLabel,
            'prevMonthLabel' => $prevMonthLabel,
            'wajibCredit' => $wajibCredit,
            'wajibDebit' => $wajibDebit,
            'sukarelaCredit' => $sukarelaCredit,
            'sukarelaDebit' => $sukarelaDebit,
            'totalCredit' => $totalCredit,
            'totalDebit' => $totalDebit,
            'creditCount' => $creditCount,
            'debitCount' => $debitCount,
            'withdrawalTxCount' => $withdrawalTxCount,
            'filteredTransactionsCount' => $filteredTransactionsCount,
            'pendingCount' => $pendingCount,
            'pendingNominal' => $pendingNominal,
            'approvedCount' => $approvedCount,
            'approvedNominal' => $approvedNominal,
            'rejectedCount' => $rejectedCount,
            'rejectedNominal' => $rejectedNominal,
            'pendingWithdrawalsCount' => $pendingWithdrawalsCount,
            'pendingWithdrawalsNominal' => $pendingWithdrawalsNominal,
            'acceptedWithdrawalsCount' => $acceptedWithdrawalsCount,
            'acceptedWithdrawalsNominal' => $acceptedWithdrawalsNominal,
            'approvedWithdrawalsCount' => $approvedWithdrawalsCount,
            'approvedWithdrawalsNominal' => $approvedWithdrawalsNominal,
            'paidWithdrawalsCount' => $paidWithdrawalsCount,
            'paidWithdrawalsNominal' => $paidWithdrawalsNominal,
            'rejectedWithdrawalsCount' => $rejectedWithdrawalsCount,
            'rejectedWithdrawalsNominal' => $rejectedWithdrawalsNominal,
            'totalWithdrawalsCount' => $totalWithdrawalsCount,
            'totalWithdrawalsNominal' => $totalWithdrawalsNominal,
            'selectedDivisionName' => $selectedDivisionName,
            'selectedWithdrawalDivisionName' => $selectedWithdrawalDivisionName,
            'isDivisionScoped' => $isDivisionScoped,
            'adminDivisionName' => $adminDivisionName,
        ])->layout('layouts.app');
    }
}
