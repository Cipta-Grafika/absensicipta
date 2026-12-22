<?php

namespace App\Livewire\Admin;

use App\Models\Division;
use App\Models\DivisionWallet;
use App\Models\DivisionSavingTransaction;
use App\Services\DivisionSavingService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class DivisionSavingComponent extends Component
{
    use WithPagination, WithFileUploads;

    // View state & Active Scopes
    public ?int $selectedDivisionId = null;
    public string $selectedMonth = '';
    public string $search = '';
    public string $selectedWalletId = '';
    public string $selectedType = ''; // '', 'credit', 'debit'
    public string $selectedStatus = ''; // '', 'pending', 'approved', 'rejected'

    // Modal Input Transaksi
    public bool $showTransactionModal = false;
    public ?int $form_division_id = null;
    public string $form_wallet_mode = 'select'; // 'select' or 'new'
    public string $form_wallet_id = '';
    public string $form_new_wallet_title = '';
    public string $form_type = 'credit'; // 'credit' or 'debit'
    public $form_amount = null;
    public string $form_date = '';
    public string $form_description = '';
    public string $form_reference_number = '';
    public $form_proof = null;
    public bool $form_auto_approve = true; // Khusus Owner/Superadmin
    public bool $form_confirm_large_amount = false;

    // Modal Edit Transaksi Mutasi
    public bool $showEditTxModal = false;
    public ?string $editingTxId = null;
    public ?DivisionSavingTransaction $editingTx = null;
    public string $edit_wallet_mode = 'select'; // 'select' or 'new'
    public string $edit_wallet_id = '';
    public string $edit_new_wallet_title = '';
    public string $edit_type = 'credit'; // 'credit' or 'debit'
    public $edit_amount = null;
    public string $edit_date = '';
    public string $edit_description = '';
    public string $edit_reference_number = '';
    public string $edit_reason = '';
    public $edit_proof = null;
    public bool $edit_confirm_large_amount = false;
    public string $editErrorMessage = '';

    // Modal Approval (Khusus Owner/Superadmin)
    public bool $showApproveModal = false;
    public ?string $approvingTxId = null;
    public ?DivisionSavingTransaction $approvingTx = null;

    // Modal Rejection (Khusus Owner/Superadmin)
    public bool $showRejectModal = false;
    public ?string $rejectingTxId = null;
    public ?DivisionSavingTransaction $rejectingTx = null;
    public string $rejectionReason = '';

    // Modal Edit Wallet
    public bool $showEditWalletModal = false;
    public ?string $editingWalletId = null;
    public string $editingWalletTitle = '';
    public string $editingWalletDescription = '';

    // Modal Viewer Bukti
    public bool $showProofModal = false;
    public ?string $selectedProofUrl = null;
    public ?string $selectedProofTitle = null;

    // Error message banner
    public string $errorMessage = '';

    protected function rules(): array
    {
        return [
            'form_division_id' => 'required|exists:divisions,id',
            'form_type' => 'required|in:credit,debit',
            'form_amount' => 'required',
            'form_date' => 'required|date',
            'form_description' => 'required|string|min:3|max:255',
            'form_reference_number' => 'nullable|string|max:100',
            'form_proof' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ];
    }

    public function mount()
    {
        $user = Auth::user();
        if (!$user) {
            abort(403);
        }

        // Authorization check: Only Admin, Superadmin, Owner, or Payroll
        if (!$user->isAdmin && !$user->isOwner && !$user->isPayroll && !$user->isSuperadmin) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk mengakses Tabungan Divisi.');
        }

        $this->selectedMonth = date('Y-m');
        $this->form_date = date('Y-m-d');

        // Initial division resolution
        if ($user->isOwner || $user->isSuperadmin) {
            $firstDiv = Division::orderBy('name')->first();
            $this->selectedDivisionId = $firstDiv?->id;
            $this->form_division_id = $firstDiv?->id;
            $this->form_auto_approve = true;
        } else {
            $this->selectedDivisionId = $user->division_id;
            $this->form_division_id = $user->division_id;
            $this->form_auto_approve = false;
        }
    }

    public function updatedSelectedDivisionId($val)
    {
        $this->validateDivisionAccess((int)$val);
        $this->selectedWalletId = '';
        $this->resetPage();
    }

    public function updatedSelectedMonth()
    {
        $this->resetPage();
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedSelectedWalletId()
    {
        $this->resetPage();
    }

    public function updatedSelectedType()
    {
        $this->resetPage();
    }

    public function updatedSelectedStatus()
    {
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->search = '';
        $this->selectedWalletId = '';
        $this->selectedType = '';
        $this->selectedStatus = '';
        $this->selectedMonth = date('Y-m');
        $this->resetPage();
    }

    #[On('change-division')]
    public function handleDivisionChange($id)
    {
        $this->selectedDivisionId = (int) $id;
        $this->updatedSelectedDivisionId($id);
    }

    #[On('open-transaction-modal')]
    public function openTransactionModal(?string $walletId = null, string $type = 'credit')
    {
        $this->errorMessage = '';
        $this->resetValidation();

        $user = Auth::user();
        $this->form_type = in_array($type, ['credit', 'debit']) ? $type : 'credit';
        $this->form_date = date('Y-m-d');
        $this->form_amount = null;
        $this->form_description = '';
        $this->form_reference_number = '';
        $this->form_proof = null;
        $this->form_confirm_large_amount = false;
        $this->form_auto_approve = $user->isOwner || $user->isSuperadmin;

        if ($user->isOwner || $user->isSuperadmin) {
            $this->form_division_id = $this->selectedDivisionId ?: Division::orderBy('name')->value('id');
        } else {
            $this->form_division_id = $user->division_id;
        }

        if ($walletId) {
            $this->form_wallet_mode = 'select';
            $this->form_wallet_id = $walletId;
            $this->form_new_wallet_title = '';
        } else {
            $existingWallets = DivisionWallet::where('division_id', $this->form_division_id)
                ->where('is_active', true)
                ->get();

            if ($existingWallets->isEmpty()) {
                $this->form_wallet_mode = 'new';
                $this->form_wallet_id = '';
            } else {
                $this->form_wallet_mode = 'select';
                $this->form_wallet_id = $existingWallets->first()->id;
            }
            $this->form_new_wallet_title = '';
        }

        $this->showTransactionModal = true;
    }

    public function closeTransactionModal()
    {
        $this->showTransactionModal = false;
        $this->form_proof = null;
        $this->form_confirm_large_amount = false;
        $this->errorMessage = '';
    }

    public function updatedFormAmount()
    {
        $this->form_confirm_large_amount = false;
        $this->resetErrorBag('form_amount');
        $this->resetErrorBag('form_confirm_large_amount');
    }

    public function updatedEditAmount()
    {
        $this->edit_confirm_large_amount = false;
        $this->resetErrorBag('edit_amount');
        $this->resetErrorBag('edit_confirm_large_amount');
    }

    public function addAmount(float|int $nominal)
    {
        $this->resetErrorBag('form_amount');
        try {
            $current = DivisionSavingService::parseAmount($this->form_amount);
            $next = $current + (int) round($nominal);
            if ($next > DivisionSavingService::MAX_AMOUNT) {
                $this->addError('form_amount', 'Nominal melebihi batas maksimum (Rp 999.999.999.999).');
                return;
            }
            $this->form_amount = $next;
            $this->form_confirm_large_amount = false;
        } catch (\InvalidArgumentException $e) {
            $this->addError('form_amount', $e->getMessage());
        }
    }

    public function resetAmount()
    {
        $this->form_amount = null;
        $this->form_confirm_large_amount = false;
        $this->resetErrorBag('form_amount');
        $this->resetErrorBag('form_confirm_large_amount');
    }

    public function addEditAmount(float|int $nominal)
    {
        $this->resetErrorBag('edit_amount');
        try {
            $current = DivisionSavingService::parseAmount($this->edit_amount);
            $next = $current + (int) round($nominal);
            if ($next > DivisionSavingService::MAX_AMOUNT) {
                $this->addError('edit_amount', 'Nominal melebihi batas maksimum (Rp 999.999.999.999).');
                return;
            }
            $this->edit_amount = $next;
            $this->edit_confirm_large_amount = false;
        } catch (\InvalidArgumentException $e) {
            $this->addError('edit_amount', $e->getMessage());
        }
    }

    public function resetEditAmount()
    {
        $this->edit_amount = null;
        $this->edit_confirm_large_amount = false;
        $this->resetErrorBag('edit_amount');
        $this->resetErrorBag('edit_confirm_large_amount');
    }

    public function saveTransaction()
    {
        $user = Auth::user();
        $this->errorMessage = '';

        // Security check for division access
        $targetDivId = (int) ($user->isOwner || $user->isSuperadmin ? $this->form_division_id : $user->division_id);
        $this->validateDivisionAccess($targetDivId);

        $rules = $this->rules();
        if ($this->form_wallet_mode === 'new') {
            $rules['form_new_wallet_title'] = 'required|string|min:2|max:100';
        } else {
            $rules['form_wallet_id'] = 'required|exists:division_wallets,id';
        }

        $this->validate($rules);

        // Parse & validate nominal secara aman (anti salah pemisah ribuan / desimal sen)
        try {
            $parsedAmount = DivisionSavingService::parseAmount($this->form_amount);
        } catch (\InvalidArgumentException $e) {
            $this->addError('form_amount', $e->getMessage());
            return;
        }

        if ($parsedAmount < DivisionSavingService::MIN_AMOUNT) {
            $this->addError('form_amount', 'Nominal transaksi minimal Rp ' . number_format(DivisionSavingService::MIN_AMOUNT, 0, ',', '.') . '.');
            return;
        }

        if ($parsedAmount >= DivisionSavingService::LARGE_AMOUNT_THRESHOLD && !$this->form_confirm_large_amount) {
            $this->addError('form_confirm_large_amount', 'Nominal besar (≥ Rp ' . number_format(DivisionSavingService::LARGE_AMOUNT_THRESHOLD, 0, ',', '.') . ') wajib dicentang konfirmasi Terbilang terlebih dahulu.');
            return;
        }

        $this->form_amount = $parsedAmount;

        // Upload proof if present
        $proofPath = null;
        if ($this->form_proof) {
            $proofPath = $this->form_proof->store('division-saving-proofs', 'public');
        }

        try {
            if ($this->form_wallet_mode === 'new') {
                $walletOrTitle = trim($this->form_new_wallet_title);
            } else {
                $walletOrTitle = DivisionWallet::where('id', $this->form_wallet_id)
                    ->where('division_id', $targetDivId)
                    ->firstOrFail();
            }

            $autoApprove = ($user->isOwner || $user->isSuperadmin) ? $this->form_auto_approve : false;

            $tx = DivisionSavingService::recordTransaction(
                divisionId: $targetDivId,
                walletOrTitle: $walletOrTitle,
                type: $this->form_type,
                amount: $parsedAmount,
                description: $this->form_description,
                actor: $user,
                transactionDate: $this->form_date,
                referenceNumber: $this->form_reference_number ?: null,
                proofAttachmentPath: $proofPath,
                autoApprove: $autoApprove
            );

            $this->closeTransactionModal();

            if ($tx->status === 'approved') {
                $this->dispatch('notify', "Transaksi {$tx->transaction_code} berhasil dicatat dan disetujui langsung!");
            } else {
                $this->dispatch('notify', "Pengajuan transaksi {$tx->transaction_code} berhasil dikirim dan menunggu persetujuan Owner.");
            }
        } catch (\Throwable $e) {
            if ($proofPath && Storage::disk('public')->exists($proofPath)) {
                Storage::disk('public')->delete($proofPath);
            }
            $this->errorMessage = $e->getMessage();
        }
    }

    // --- EDIT MUTATION ACTIONS ---

    public function openEditTransactionModal(string $txId)
    {
        $user = Auth::user();
        $this->errorMessage = '';
        $this->editErrorMessage = '';
        $this->resetValidation();

        $relations = ['wallet', 'division', 'creator', 'approver'];
        if (DivisionSavingTransaction::hasEditAuditColumns()) {
            $relations[] = 'editor';
        }

        $tx = DivisionSavingTransaction::with($relations)->findOrFail($txId);
        $this->validateDivisionAccess($tx->division_id);

        $isOwnerOrSuperadmin = $user->isOwner || $user->isSuperadmin;

        if ($tx->status === 'rejected') {
            $this->errorMessage = "Transaksi {$tx->transaction_code} berstatus Ditolak dan tidak dapat diedit.";
            return;
        }

        if ($tx->status === 'approved' && !$isOwnerOrSuperadmin) {
            abort(403, 'Hanya Owner atau Superadmin yang dapat mengedit transaksi yang sudah disetujui.');
        }

        if ($tx->status === 'pending' && !$isOwnerOrSuperadmin && $tx->created_by !== $user->id) {
            abort(403, 'Admin hanya dapat mengedit pengajuan pending miliknya sendiri.');
        }

        $this->editingTxId = $tx->id;
        $this->editingTx = $tx;
        $this->edit_wallet_mode = 'select';
        $this->edit_wallet_id = (string) $tx->wallet_id;
        $this->edit_new_wallet_title = '';
        $this->edit_type = $tx->transaction_type;
        $this->edit_amount = (int) round((float) $tx->amount);
        $this->edit_date = $tx->transaction_date ? $tx->transaction_date->toDateString() : date('Y-m-d');
        $this->edit_description = (string) $tx->description;
        $this->edit_reference_number = (string) ($tx->reference_number ?? '');
        $this->edit_reason = '';
        $this->edit_proof = null;
        $this->edit_confirm_large_amount = false;
        $this->showEditTxModal = true;
    }

    public function closeEditTransactionModal()
    {
        $this->showEditTxModal = false;
        $this->editingTxId = null;
        $this->editingTx = null;
        $this->edit_proof = null;
        $this->edit_reason = '';
        $this->edit_confirm_large_amount = false;
        $this->editErrorMessage = '';
        $this->resetValidation();
    }

    public function saveEditedTransaction()
    {
        $user = Auth::user();
        $this->editErrorMessage = '';

        if (!$this->editingTxId) {
            return;
        }

        $tx = DivisionSavingTransaction::with(['wallet', 'division'])->findOrFail($this->editingTxId);
        $this->validateDivisionAccess($tx->division_id);

        $isOwnerOrSuperadmin = $user->isOwner || $user->isSuperadmin;
        if ($tx->status === 'rejected') {
            $this->editErrorMessage = "Transaksi {$tx->transaction_code} berstatus Ditolak dan tidak dapat diedit.";
            return;
        }
        if ($tx->status === 'approved' && !$isOwnerOrSuperadmin) {
            abort(403, 'Hanya Owner atau Superadmin yang dapat mengedit transaksi yang sudah disetujui.');
        }
        if ($tx->status === 'pending' && !$isOwnerOrSuperadmin && $tx->created_by !== $user->id) {
            abort(403, 'Admin hanya dapat mengedit pengajuan pending miliknya sendiri.');
        }

        $rules = [
            'edit_type' => 'required|in:credit,debit',
            'edit_amount' => 'required',
            'edit_date' => 'required|date',
            'edit_description' => 'required|string|min:3|max:255',
            'edit_reference_number' => 'nullable|string|max:100',
            'edit_proof' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ];

        if ($this->edit_wallet_mode === 'new') {
            $rules['edit_new_wallet_title'] = 'required|string|min:2|max:100';
        } else {
            $rules['edit_wallet_id'] = 'required|exists:division_wallets,id';
        }

        if ($tx->status === 'approved') {
            $rules['edit_reason'] = 'required|string|min:3|max:255';
        } else {
            $rules['edit_reason'] = 'nullable|string|max:255';
        }

        $this->validate($rules, [
            'edit_reason.required' => 'Alasan koreksi wajib diisi untuk transaksi yang sudah disetujui.',
            'edit_reason.min' => 'Alasan koreksi minimal 3 karakter.',
        ]);

        try {
            $parsedAmount = DivisionSavingService::parseAmount($this->edit_amount);
        } catch (\InvalidArgumentException $e) {
            $this->addError('edit_amount', $e->getMessage());
            return;
        }

        if ($parsedAmount < DivisionSavingService::MIN_AMOUNT) {
            $this->addError('edit_amount', 'Nominal transaksi minimal Rp ' . number_format(DivisionSavingService::MIN_AMOUNT, 0, ',', '.') . '.');
            return;
        }

        if ($parsedAmount >= DivisionSavingService::LARGE_AMOUNT_THRESHOLD && !$this->edit_confirm_large_amount) {
            $this->addError('edit_confirm_large_amount', 'Nominal besar (≥ Rp ' . number_format(DivisionSavingService::LARGE_AMOUNT_THRESHOLD, 0, ',', '.') . ') wajib dicentang konfirmasi Terbilang terlebih dahulu.');
            return;
        }

        $this->edit_amount = $parsedAmount;

        $proofPath = null;
        if ($this->edit_proof) {
            $proofPath = $this->edit_proof->store('division-saving-proofs', 'public');
        }

        try {
            $payload = [
                'transaction_type' => $this->edit_type,
                'amount' => $parsedAmount,
                'transaction_date' => $this->edit_date,
                'description' => $this->edit_description,
                'reference_number' => $this->edit_reference_number ?: null,
                'edit_reason' => $this->edit_reason,
            ];

            if ($this->edit_wallet_mode === 'new') {
                $payload['new_wallet_title'] = trim($this->edit_new_wallet_title);
            } else {
                $payload['wallet_id'] = $this->edit_wallet_id;
            }

            if ($proofPath) {
                $payload['proof_attachment_path'] = $proofPath;
            }

            $updatedTx = DivisionSavingService::updateTransaction($tx, $payload, $user);

            $this->closeEditTransactionModal();
            if ($updatedTx->status === 'approved') {
                $this->dispatch('notify', "Transaksi {$updatedTx->transaction_code} berhasil dikoreksi dan saldo dompet telah direkonsiliasi ulang.");
            } else {
                $this->dispatch('notify', "Pengajuan {$updatedTx->transaction_code} berhasil diperbarui.");
            }
        } catch (\Throwable $e) {
            if ($proofPath && Storage::disk('public')->exists($proofPath)) {
                Storage::disk('public')->delete($proofPath);
            }
            $this->editErrorMessage = $e->getMessage();
        }
    }

    // --- APPROVAL ACTIONS (OWNER / SUPERADMIN) ---

    public function openApproveModal(string $txId)
    {
        $user = Auth::user();
        if (!$user->isOwner && !$user->isSuperadmin) {
            abort(403);
        }

        $this->errorMessage = '';
        $this->approvingTxId = $txId;
        $this->approvingTx = DivisionSavingTransaction::with(['wallet', 'creator'])->findOrFail($txId);
        $this->showApproveModal = true;
    }

    public function closeApproveModal()
    {
        $this->showApproveModal = false;
        $this->approvingTxId = null;
        $this->approvingTx = null;
        $this->errorMessage = '';
    }

    public function executeApprove()
    {
        $user = Auth::user();
        if (!$user->isOwner && !$user->isSuperadmin) {
            abort(403);
        }

        $this->errorMessage = '';
        try {
            DivisionSavingService::approveTransaction($this->approvingTxId, $user);
            $this->closeApproveModal();
            $this->dispatch('notify', 'Pengajuan transaksi berhasil disetujui! Saldo dompet telah diperbarui.');
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    // --- REJECTION ACTIONS (OWNER / SUPERADMIN) ---

    public function openRejectModal(string $txId)
    {
        $user = Auth::user();
        if (!$user->isOwner && !$user->isSuperadmin) {
            abort(403);
        }

        $this->errorMessage = '';
        $this->resetValidation();
        $this->rejectingTxId = $txId;
        $this->rejectingTx = DivisionSavingTransaction::with(['wallet', 'creator'])->findOrFail($txId);
        $this->rejectionReason = '';
        $this->showRejectModal = true;
    }

    public function closeRejectModal()
    {
        $this->showRejectModal = false;
        $this->rejectingTxId = null;
        $this->rejectingTx = null;
        $this->rejectionReason = '';
        $this->errorMessage = '';
    }

    public function executeReject()
    {
        $user = Auth::user();
        if (!$user->isOwner && !$user->isSuperadmin) {
            abort(403);
        }

        $this->validate([
            'rejectionReason' => 'required|string|min:3|max:500',
        ]);

        $this->errorMessage = '';
        try {
            DivisionSavingService::rejectTransaction($this->rejectingTxId, $user, $this->rejectionReason);
            $this->closeRejectModal();
            $this->dispatch('notify', 'Pengajuan transaksi berhasil ditolak.');
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    // --- CANCEL TRANSACTION (ADMIN / PEMBUAT PENGAJUAN) ---

    public function cancelTransaction(string $txId)
    {
        $this->errorMessage = '';
        try {
            DivisionSavingService::cancelTransaction($txId, Auth::user());
            $this->dispatch('notify', 'Pengajuan transaksi berhasil dibatalkan.');
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    // --- WALLET EDITING ---

    public function openEditWalletModal(string $walletId)
    {
        $user = Auth::user();
        $wallet = DivisionWallet::findOrFail($walletId);
        $this->validateDivisionAccess($wallet->division_id);

        $this->editingWalletId = $wallet->id;
        $this->editingWalletTitle = $wallet->title;
        $this->editingWalletDescription = $wallet->description ?? '';
        $this->showEditWalletModal = true;
    }

    public function saveWalletChanges()
    {
        $this->validate([
            'editingWalletTitle' => 'required|string|min:2|max:100',
            'editingWalletDescription' => 'nullable|string|max:255',
        ]);

        $wallet = DivisionWallet::findOrFail($this->editingWalletId);
        $this->validateDivisionAccess($wallet->division_id);

        $wallet->title = trim($this->editingWalletTitle);
        $wallet->description = trim($this->editingWalletDescription);
        $wallet->updated_by = Auth::id();
        $wallet->save();

        $this->showEditWalletModal = false;
        $this->dispatch('notify', 'Data dompet divisi berhasil diperbarui!');
    }

    // --- PROOF VIEWER ---

    public function openProofModal(string $txId)
    {
        $tx = DivisionSavingTransaction::with('wallet')->findOrFail($txId);
        $this->validateDivisionAccess($tx->division_id);

        if (!$tx->proof_attachment_path) {
            return;
        }

        $this->selectedProofUrl = asset('storage/' . $tx->proof_attachment_path);
        $this->selectedProofTitle = "Bukti: {$tx->transaction_code} - {$tx->wallet->title}";
        $this->showProofModal = true;
    }

    public function closeProofModal()
    {
        $this->showProofModal = false;
        $this->selectedProofUrl = null;
        $this->selectedProofTitle = null;
    }

    protected function validateDivisionAccess(int $divisionId): void
    {
        $user = Auth::user();
        if ($user->isOwner || $user->isSuperadmin) {
            return;
        }

        if (!$user->hasDivisionAccess($divisionId)) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki akses ke divisi ini.');
        }
    }

    public function render()
    {
        $user = Auth::user();
        $isOwnerOrSuperadmin = $user->isOwner || $user->isSuperadmin;

        // Resolve accessible divisions list
        $divisions = $isOwnerOrSuperadmin
            ? Division::orderBy('name')->get()
            : $user->getAccessibleDivisions();

        // Ensure active division is valid
        $activeDivId = (int) ($isOwnerOrSuperadmin ? ($this->selectedDivisionId ?: $divisions->first()?->id) : $user->division_id);

        // Fetch summary metrics (only approved balances)
        $summary = DivisionSavingService::getDivisionSummary($activeDivId, $this->selectedMonth ?: null);

        // Fetch all wallets for this division
        $wallets = DivisionWallet::where('division_id', $activeDivId)
            ->where('is_active', true)
            ->withCount([
                'transactions as total_transactions_count',
                'transactions as approved_transactions_count' => fn($q) => $q->where('status', 'approved'),
                'transactions as pending_transactions_count' => fn($q) => $q->where('status', 'pending'),
            ])
            ->orderBy('title')
            ->get();

        // Form wallets (for modal select)
        $formWallets = DivisionWallet::where('division_id', $this->form_division_id ?: $activeDivId)
            ->where('is_active', true)
            ->orderBy('title')
            ->get();

        // Edit wallets (always scoped to the editing transaction's division)
        $editWallets = $this->editingTx
            ? DivisionWallet::where('division_id', $this->editingTx->division_id)
                ->where('is_active', true)
                ->orderBy('title')
                ->get()
            : collect();

        $hasEditAuditColumns = DivisionSavingTransaction::hasEditAuditColumns();

        // Status counts for tabs
        $statusCounts = [
            'all' => DivisionSavingTransaction::where('division_id', $activeDivId)
                ->when($this->selectedMonth, function ($q) {
                    $start = Carbon::parse($this->selectedMonth . '-01')->startOfMonth()->toDateString();
                    $end = Carbon::parse($this->selectedMonth . '-01')->endOfMonth()->toDateString();
                    $q->whereBetween('transaction_date', [$start, $end]);
                })->count(),
            'pending' => DivisionSavingTransaction::where('division_id', $activeDivId)
                ->where('status', 'pending')
                ->count(),
            'approved' => DivisionSavingTransaction::where('division_id', $activeDivId)
                ->where('status', 'approved')
                ->when($this->selectedMonth, function ($q) {
                    $start = Carbon::parse($this->selectedMonth . '-01')->startOfMonth()->toDateString();
                    $end = Carbon::parse($this->selectedMonth . '-01')->endOfMonth()->toDateString();
                    $q->whereBetween('transaction_date', [$start, $end]);
                })->count(),
            'rejected' => DivisionSavingTransaction::where('division_id', $activeDivId)
                ->where('status', 'rejected')
                ->when($this->selectedMonth, function ($q) {
                    $start = Carbon::parse($this->selectedMonth . '-01')->startOfMonth()->toDateString();
                    $end = Carbon::parse($this->selectedMonth . '-01')->endOfMonth()->toDateString();
                    $q->whereBetween('transaction_date', [$start, $end]);
                })->count(),
        ];

        // Transactions Query
        $relations = ['wallet', 'creator', 'approver', 'rejector'];
        if ($hasEditAuditColumns) {
            $relations[] = 'editor';
        }
        $txQuery = DivisionSavingTransaction::with($relations)
            ->where('division_id', $activeDivId)
            ->when($this->selectedStatus, fn($q) => $q->where('status', $this->selectedStatus))
            ->when($this->selectedWalletId, fn($q) => $q->where('wallet_id', $this->selectedWalletId))
            ->when($this->selectedType, fn($q) => $q->where('transaction_type', $this->selectedType))
            ->when($this->selectedMonth, function ($q) {
                $start = Carbon::parse($this->selectedMonth . '-01')->startOfMonth()->toDateString();
                $end = Carbon::parse($this->selectedMonth . '-01')->endOfMonth()->toDateString();
                $q->whereBetween('transaction_date', [$start, $end]);
            })
            ->when($this->search, function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('transaction_code', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhere('reference_number', 'like', $term);
                });
            })
            ->orderBy('created_at', 'desc');

        $transactions = $txQuery->paginate(15);

        return view('livewire.admin.division-saving-component', [
            'divisions' => $divisions,
            'wallets' => $wallets,
            'formWallets' => $formWallets,
            'editWallets' => $editWallets,
            'summary' => $summary,
            'statusCounts' => $statusCounts,
            'transactions' => $transactions,
            'isOwnerOrSuperadmin' => $isOwnerOrSuperadmin,
            'activeDivision' => Division::find($activeDivId),
            'hasEditAuditColumns' => $hasEditAuditColumns,
            'minAmount' => DivisionSavingService::MIN_AMOUNT,
            'maxAmount' => DivisionSavingService::MAX_AMOUNT,
            'largeAmountThreshold' => DivisionSavingService::LARGE_AMOUNT_THRESHOLD,
        ])->layout('layouts.app');
    }
}
