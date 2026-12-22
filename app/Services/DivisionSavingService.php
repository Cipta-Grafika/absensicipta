<?php

namespace App\Services;

use App\Models\Division;
use App\Models\DivisionWallet;
use App\Models\DivisionSavingTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class DivisionSavingService
{
    public const MIN_AMOUNT = 1000;
    public const MAX_AMOUNT = 999_999_999_999;
    public const LARGE_AMOUNT_THRESHOLD = 50_000_000;

    /**
     * Parsing nominal Rupiah yang aman dan tahan salah format (pemisah ribuan titik/koma, desimal ,00/.00, prefix Rp).
     * Menolak nilai negatif, pecahan non-nol (sen), karakter tidak valid, atau melebihi batas maksimum.
     */
    public static function parseAmount(mixed $raw): int
    {
        if ($raw === null || $raw === '') {
            return 0;
        }

        if (is_int($raw)) {
            if ($raw < 0) {
                throw new InvalidArgumentException('Nominal transaksi tidak boleh bernilai negatif.');
            }
            if ($raw > self::MAX_AMOUNT) {
                throw new InvalidArgumentException('Nominal transaksi melebihi batas maksimum (Rp 999.999.999.999).');
            }
            return $raw;
        }

        if (is_float($raw)) {
            if (is_nan($raw) || is_infinite($raw)) {
                throw new InvalidArgumentException('Nominal transaksi tidak valid.');
            }
            if ($raw < 0) {
                throw new InvalidArgumentException('Nominal transaksi tidak boleh bernilai negatif.');
            }
            if (abs($raw - round($raw)) > 0.0001) {
                throw new InvalidArgumentException('Nominal harus berupa angka bulat Rupiah tanpa pecahan desimal (sen).');
            }
            $intVal = (int) round($raw);
            if ($intVal > self::MAX_AMOUNT) {
                throw new InvalidArgumentException('Nominal transaksi melebihi batas maksimum (Rp 999.999.999.999).');
            }
            return $intVal;
        }

        $str = trim((string) $raw);
        if ($str === '') {
            return 0;
        }

        // Hapus prefix mata uang, spasi, dan akhiran ",-"
        $str = preg_replace('/^(?:rp|idr)\.?\s*/i', '', $str);
        $str = preg_replace('/[\s\x{00A0}]+/u', '', $str);
        $str = preg_replace('/,-$/', '', $str);

        if ($str === '' || $str === null) {
            return 0;
        }

        if (str_starts_with($str, '-')) {
            throw new InvalidArgumentException('Nominal transaksi tidak boleh bernilai negatif.');
        }

        $hasDot = str_contains($str, '.');
        $hasComma = str_contains($str, ',');

        if ($hasDot && $hasComma) {
            $lastDot = strrpos($str, '.');
            $lastComma = strrpos($str, ',');
            $decimalPos = max($lastDot, $lastComma);
            $intPart = substr($str, 0, $decimalPos);
            $decPart = substr($str, $decimalPos + 1);

            if (!preg_match('/^0*$/', $decPart)) {
                throw new InvalidArgumentException('Nominal harus berupa angka bulat Rupiah tanpa pecahan desimal (sen).');
            }
            $digits = str_replace(['.', ','], '', $intPart);
        } elseif ($hasComma) {
            if (preg_match('/,(\d{1,2})$/', $str, $matches)) {
                if (!preg_match('/^0*$/', $matches[1])) {
                    throw new InvalidArgumentException('Nominal harus berupa angka bulat Rupiah tanpa pecahan desimal (sen).');
                }
                $digits = substr($str, 0, -(strlen($matches[1]) + 1));
                $digits = str_replace(',', '', $digits);
            } else {
                $digits = str_replace(',', '', $str);
            }
        } elseif ($hasDot) {
            if (preg_match('/\.(\d{1,2})$/', $str, $matches)) {
                if (!preg_match('/^0*$/', $matches[1])) {
                    throw new InvalidArgumentException('Nominal harus berupa angka bulat Rupiah tanpa pecahan desimal (sen).');
                }
                $digits = substr($str, 0, -(strlen($matches[1]) + 1));
                $digits = str_replace('.', '', $digits);
            } else {
                $digits = str_replace('.', '', $str);
            }
        } else {
            $digits = $str;
        }

        if ($digits === '' || !preg_match('/^\d+$/', $digits)) {
            throw new InvalidArgumentException('Format nominal tidak valid. Gunakan angka bulat Rupiah saja.');
        }

        $digits = ltrim($digits, '0');
        if ($digits === '') {
            return 0;
        }

        // Cegah integer overflow sebelum cast
        if (strlen($digits) > 12) {
            throw new InvalidArgumentException('Nominal transaksi melebihi batas maksimum (Rp 999.999.999.999).');
        }

        $intVal = (int) $digits;
        if ($intVal > self::MAX_AMOUNT) {
            throw new InvalidArgumentException('Nominal transaksi melebihi batas maksimum (Rp 999.999.999.999).');
        }

        return $intVal;
    }

    /**
     * Konversi nominal integer Rupiah ke ejaan bahasa Indonesia (Terbilang) untuk verifikasi anti salah ketik.
     */
    public static function terbilang(int $number): string
    {
        if ($number < 0) {
            return 'Minus ' . self::terbilang(abs($number));
        }
        if ($number === 0) {
            return 'Nol';
        }

        $words = [
            '', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan',
            'Sepuluh', 'Sebelas',
        ];

        if ($number < 12) {
            return $words[$number];
        }
        if ($number < 20) {
            return self::terbilang($number - 10) . ' Belas';
        }
        if ($number < 100) {
            $rem = $number % 10;
            return self::terbilang(intdiv($number, 10)) . ' Puluh' . ($rem ? ' ' . self::terbilang($rem) : '');
        }
        if ($number < 200) {
            $rem = $number - 100;
            return 'Seratus' . ($rem ? ' ' . self::terbilang($rem) : '');
        }
        if ($number < 1000) {
            $rem = $number % 100;
            return self::terbilang(intdiv($number, 100)) . ' Ratus' . ($rem ? ' ' . self::terbilang($rem) : '');
        }
        if ($number < 2000) {
            $rem = $number - 1000;
            return 'Seribu' . ($rem ? ' ' . self::terbilang($rem) : '');
        }
        if ($number < 1_000_000) {
            $rem = $number % 1000;
            return self::terbilang(intdiv($number, 1000)) . ' Ribu' . ($rem ? ' ' . self::terbilang($rem) : '');
        }
        if ($number < 1_000_000_000) {
            $rem = $number % 1_000_000;
            return self::terbilang(intdiv($number, 1_000_000)) . ' Juta' . ($rem ? ' ' . self::terbilang($rem) : '');
        }
        if ($number < 1_000_000_000_000) {
            $rem = $number % 1_000_000_000;
            return self::terbilang(intdiv($number, 1_000_000_000)) . ' Miliar' . ($rem ? ' ' . self::terbilang($rem) : '');
        }

        $rem = $number % 1_000_000_000_000;
        return self::terbilang(intdiv($number, 1_000_000_000_000)) . ' Triliun' . ($rem ? ' ' . self::terbilang($rem) : '');
    }

    /**
     * Cari dompet berdasarkan judul di divisi bersangkutan, atau buat baru jika belum ada.
     */
    public static function findOrCreateWallet(int $divisionId, string $title, ?User $actor = null): DivisionWallet
    {
        if ($actor && !$actor->isOwner && !$actor->isSuperadmin && !$actor->hasDivisionAccess($divisionId)) {
            throw new AuthorizationException("User tidak memiliki akses ke divisi {$divisionId}.");
        }

        $cleanTitle = trim(preg_replace('/\s+/', ' ', $title));
        if (empty($cleanTitle)) {
            throw new InvalidArgumentException('Judul dompet alokasi tidak boleh kosong.');
        }

        return DivisionWallet::firstOrCreate(
            [
                'division_id' => $divisionId,
                'title' => $cleanTitle,
            ],
            [
                'slug' => Str::slug($cleanTitle),
                'current_balance' => 0,
                'is_active' => true,
                'created_by' => $actor?->id,
            ]
        );
    }

    /**
     * Catat transaksi mutasi (Credit/Deposit atau Debit/Pengeluaran).
     * ADMIN: Otomatis masuk sebagai 'pending' (pengajuan) tanpa langsung memotong/menambah saldo.
     * OWNER/SUPERADMIN: Bisa langsung disetujui ('approved') atau dibuat sebagai 'pending'.
     */
    public static function recordTransaction(
        int $divisionId,
        string|DivisionWallet $walletOrTitle,
        string $type,
        int|float|string $amount,
        string $description,
        User $actor,
        ?string $transactionDate = null,
        ?string $referenceNumber = null,
        ?string $proofAttachmentPath = null,
        ?bool $autoApprove = null
    ): DivisionSavingTransaction {
        if (!$actor->isOwner && !$actor->isSuperadmin && !$actor->hasDivisionAccess($divisionId)) {
            throw new AuthorizationException("User tidak memiliki wewenang mencatat transaksi di divisi {$divisionId}.");
        }

        $parsedAmount = self::parseAmount($amount);
        if ($parsedAmount < self::MIN_AMOUNT) {
            throw new InvalidArgumentException('Nominal transaksi minimal Rp ' . number_format(self::MIN_AMOUNT, 0, ',', '.') . '.');
        }
        $amount = (float) $parsedAmount;

        $type = strtolower(trim($type));
        if (!in_array($type, ['credit', 'debit'])) {
            throw new InvalidArgumentException("Tipe transaksi '{$type}' tidak valid. Harus 'credit' atau 'debit'.");
        }

        // Resolusi status awal: Admin selalu pending, Owner/Superadmin default approved
        if ($autoApprove === null) {
            $isApproved = $actor->isOwner || $actor->isSuperadmin;
        } else {
            if ($autoApprove && !$actor->isOwner && !$actor->isSuperadmin) {
                throw new AuthorizationException('Hanya Owner atau Superadmin yang dapat langsung menyetujui transaksi.');
            }
            $isApproved = $autoApprove;
        }

        return DB::transaction(function () use (
            $divisionId,
            $walletOrTitle,
            $type,
            $amount,
            $description,
            $actor,
            $transactionDate,
            $referenceNumber,
            $proofAttachmentPath,
            $isApproved
        ) {
            // 1. Resolve Wallet
            if ($walletOrTitle instanceof DivisionWallet) {
                $wallet = $walletOrTitle;
            } else {
                $wallet = self::findOrCreateWallet($divisionId, $walletOrTitle, $actor);
            }

            // 2. Lock wallet row untuk konsistensi data
            $lockedWallet = DivisionWallet::where('id', $wallet->id)
                ->where('division_id', $divisionId)
                ->lockForUpdate()
                ->firstOrFail();

            $balanceBefore = null;
            $balanceAfter = null;

            // Jika langsung disetujui (oleh Owner)
            if ($isApproved) {
                $balanceBefore = (float) $lockedWallet->current_balance;

                if ($type === 'debit') {
                    if ($balanceBefore < $amount) {
                        $saldoFormatted = 'Rp ' . number_format($balanceBefore, 0, ',', '.');
                        throw new RuntimeException("Saldo dompet '{$lockedWallet->title}' tidak mencukupi (Tersedia: {$saldoFormatted}). Transaksi dibatalkan.");
                    }
                    $balanceAfter = $balanceBefore - $amount;
                } else {
                    $balanceAfter = $balanceBefore + $amount;
                }

                $lockedWallet->current_balance = $balanceAfter;
                $lockedWallet->updated_by = $actor->id;
                $lockedWallet->save();
            }

            // 3. Generate Transaction Code: DSV-DIV{id}-YYYYMM-XXXX
            $dateObj = $transactionDate ? Carbon::parse($transactionDate) : now();
            $prefix = 'DSV-' . $divisionId . '-' . $dateObj->format('Ym') . '-';
            $seq = DivisionSavingTransaction::where('transaction_code', 'like', $prefix . '%')->count() + 1;
            $txCode = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

            // 4. Buat Record Buku Besar
            return DivisionSavingTransaction::create([
                'transaction_code' => $txCode,
                'division_id' => $divisionId,
                'wallet_id' => $lockedWallet->id,
                'transaction_type' => $type,
                'status' => $isApproved ? 'approved' : 'pending',
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'transaction_date' => $dateObj->toDateString(),
                'description' => trim($description),
                'reference_number' => $referenceNumber ? trim($referenceNumber) : null,
                'proof_attachment_path' => $proofAttachmentPath,
                'created_by' => $actor->id,
                'approved_by' => $isApproved ? $actor->id : null,
                'approved_at' => $isApproved ? Carbon::now() : null,
            ]);
        });
    }

    /**
     * Persetujuan transaksi oleh OWNER / SUPERADMIN.
     * Mengunci saldo dompet secara pesimistis dan menerapkan kalkulasi mutasi riil.
     */
    public static function approveTransaction(string|DivisionSavingTransaction $transaction, User $approver): DivisionSavingTransaction
    {
        if (!$approver->isOwner && !$approver->isSuperadmin) {
            throw new AuthorizationException('Hanya Owner atau Superadmin yang berwenang menyetujui transaksi tabungan divisi.');
        }

        $txId = $transaction instanceof DivisionSavingTransaction ? $transaction->id : $transaction;

        return DB::transaction(function () use ($txId, $approver) {
            $tx = DivisionSavingTransaction::where('id', $txId)->lockForUpdate()->firstOrFail();

            if ($tx->status !== 'pending') {
                throw new RuntimeException("Transaksi {$tx->transaction_code} tidak dapat disetujui karena statusnya sudah '{$tx->status}'.");
            }

            $wallet = DivisionWallet::where('id', $tx->wallet_id)
                ->where('division_id', $tx->division_id)
                ->lockForUpdate()
                ->firstOrFail();

            $balanceBefore = (float) $wallet->current_balance;

            if ($tx->transaction_type === 'debit') {
                if ($balanceBefore < (float) $tx->amount) {
                    $saldoFormatted = 'Rp ' . number_format($balanceBefore, 0, ',', '.');
                    $butuhFormatted = 'Rp ' . number_format((float) $tx->amount, 0, ',', '.');
                    throw new RuntimeException("Saldo dompet '{$wallet->title}' tidak mencukupi untuk menyetujui pengeluaran ini. (Tersedia: {$saldoFormatted}, Dibutuhkan: {$butuhFormatted}).");
                }
                $balanceAfter = $balanceBefore - (float) $tx->amount;
            } else {
                $balanceAfter = $balanceBefore + (float) $tx->amount;
            }

            $wallet->current_balance = $balanceAfter;
            $wallet->updated_by = $approver->id;
            $wallet->save();

            $tx->status = 'approved';
            $tx->balance_before = $balanceBefore;
            $tx->balance_after = $balanceAfter;
            $tx->approved_by = $approver->id;
            $tx->approved_at = Carbon::now();
            $tx->save();

            return $tx;
        });
    }

    /**
     * Penolakan transaksi oleh OWNER / SUPERADMIN.
     * Saldo dompet tidak berubah sama sekali.
     */
    public static function rejectTransaction(
        string|DivisionSavingTransaction $transaction,
        User $rejector,
        ?string $rejectionNote = null
    ): DivisionSavingTransaction {
        if (!$rejector->isOwner && !$rejector->isSuperadmin) {
            throw new AuthorizationException('Hanya Owner atau Superadmin yang berwenang menolak transaksi tabungan divisi.');
        }

        $txId = $transaction instanceof DivisionSavingTransaction ? $transaction->id : $transaction;

        return DB::transaction(function () use ($txId, $rejector, $rejectionNote) {
            $tx = DivisionSavingTransaction::where('id', $txId)->lockForUpdate()->firstOrFail();

            if ($tx->status !== 'pending') {
                throw new RuntimeException("Transaksi {$tx->transaction_code} tidak dapat ditolak karena statusnya sudah '{$tx->status}'.");
            }

            $tx->status = 'rejected';
            $tx->rejected_by = $rejector->id;
            $tx->rejected_at = Carbon::now();
            $tx->rejection_note = $rejectionNote ? trim($rejectionNote) : null;
            $tx->save();

            return $tx;
        });
    }

    /**
     * Pembatalan pengajuan pending oleh pembuatnya (Admin) atau Owner sebelum disetujui.
     */
    public static function cancelTransaction(string|DivisionSavingTransaction $transaction, User $actor): void
    {
        $txId = $transaction instanceof DivisionSavingTransaction ? $transaction->id : $transaction;

        DB::transaction(function () use ($txId, $actor) {
            $tx = DivisionSavingTransaction::where('id', $txId)->lockForUpdate()->firstOrFail();

            if ($tx->status !== 'pending') {
                throw new RuntimeException("Transaksi {$tx->transaction_code} tidak dapat dibatalkan karena statusnya sudah '{$tx->status}'.");
            }

            if ($tx->created_by !== $actor->id && !$actor->isOwner && !$actor->isSuperadmin) {
                throw new AuthorizationException('Anda tidak memiliki wewenang untuk membatalkan pengajuan ini.');
            }

            $tx->delete();
        });
    }

    /**
     * Self-healing: Rekonsiliasi saldo dompet & seluruh snapshot balance_before / balance_after secara kronologis.
     * Wajib dipanggil di dalam DB::transaction jika ingin rollback otomatis saat terjadi overdraft.
     */
    public static function recalculateWalletTimeline(string $walletId, bool $enforceNoOverdraft = true, ?string $actorId = null): float
    {
        $wallet = DivisionWallet::where('id', $walletId)->lockForUpdate()->firstOrFail();

        $approvedTransactions = DivisionSavingTransaction::where('wallet_id', $walletId)
            ->where('status', 'approved')
            ->orderBy('transaction_date', 'asc')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get();

        $running = 0.0;

        foreach ($approvedTransactions as $item) {
            $amt = (float) $item->amount;
            $before = $running;
            $after = $item->transaction_type === 'credit'
                ? ($before + $amt)
                : ($before - $amt);

            if ($enforceNoOverdraft && $after < -0.009) {
                $shortfall = 'Rp ' . number_format(abs($after), 0, ',', '.');
                throw new RuntimeException(
                    "Perubahan dibatalkan: saldo dompet '{$wallet->title}' akan menjadi minus ({$shortfall}) pada transaksi {$item->transaction_code} tanggal {$item->transaction_date?->format('d/m/Y')}."
                );
            }

            if (
                $item->balance_before === null
                || $item->balance_after === null
                || abs((float) $item->balance_before - $before) > 0.009
                || abs((float) $item->balance_after - $after) > 0.009
            ) {
                DB::table('division_saving_transactions')
                    ->where('id', $item->id)
                    ->update([
                        'balance_before' => $before,
                        'balance_after' => $after,
                    ]);
            }

            $running = $after;
        }

        $finalBalance = max(0.0, $running);
        $wallet->current_balance = $finalBalance;
        if ($actorId) {
            $wallet->updated_by = $actorId;
        }
        $wallet->save();

        return $finalBalance;
    }

    /**
     * Edit transaksi mutasi tabungan divisi secara aman (atomik + pessimistic locking + audit trail).
     * - ADMIN: Hanya dapat mengedit pengajuan 'pending' miliknya sendiri pada divisinya.
     * - OWNER / SUPERADMIN: Dapat mengedit transaksi 'pending' maupun 'approved' (wajib menyertakan alasan perubahan untuk 'approved').
     * - Transaksi 'rejected' tidak dapat diedit (tetap sebagai arsip audit).
     */
    public static function updateTransaction(
        string|DivisionSavingTransaction $transaction,
        array $data,
        User $actor
    ): DivisionSavingTransaction {
        $txId = $transaction instanceof DivisionSavingTransaction ? $transaction->id : $transaction;
        $oldProofToDelete = null;

        $updatedTx = DB::transaction(function () use ($txId, $data, $actor, &$oldProofToDelete) {
            $tx = DivisionSavingTransaction::where('id', $txId)->lockForUpdate()->firstOrFail();

            if (!$actor->isOwner && !$actor->isSuperadmin && !$actor->hasDivisionAccess($tx->division_id)) {
                throw new AuthorizationException('Anda tidak memiliki wewenang mengedit transaksi di divisi ini.');
            }

            if ($tx->status === 'rejected') {
                throw new RuntimeException("Transaksi {$tx->transaction_code} berstatus 'rejected' dan tidak dapat diedit. Silakan ajukan transaksi baru.");
            }

            $isOwnerOrSuperadmin = $actor->isOwner || $actor->isSuperadmin;

            if ($tx->status === 'approved' && !$isOwnerOrSuperadmin) {
                throw new AuthorizationException('Hanya Owner atau Superadmin yang dapat mengedit transaksi yang sudah disetujui.');
            }

            if ($tx->status === 'pending' && !$isOwnerOrSuperadmin && $tx->created_by !== $actor->id) {
                throw new AuthorizationException('Admin hanya dapat mengedit pengajuan pending miliknya sendiri.');
            }

            $newAmount = self::parseAmount($data['amount'] ?? 0);
            if ($newAmount < self::MIN_AMOUNT) {
                throw new InvalidArgumentException('Nominal transaksi minimal Rp ' . number_format(self::MIN_AMOUNT, 0, ',', '.') . '.');
            }

            $newType = strtolower(trim((string) ($data['transaction_type'] ?? $tx->transaction_type)));
            if (!in_array($newType, ['credit', 'debit'], true)) {
                throw new InvalidArgumentException("Tipe transaksi '{$newType}' tidak valid. Harus 'credit' atau 'debit'.");
            }

            $newDateObj = !empty($data['transaction_date'])
                ? Carbon::parse($data['transaction_date'])
                : ($tx->transaction_date ? Carbon::parse($tx->transaction_date) : now());

            $newDescription = trim((string) ($data['description'] ?? ''));
            if (mb_strlen($newDescription) < 3) {
                throw new InvalidArgumentException('Keterangan transaksi minimal 3 karakter.');
            }

            $newReference = isset($data['reference_number']) && trim((string) $data['reference_number']) !== ''
                ? trim((string) $data['reference_number'])
                : null;

            $editReason = isset($data['edit_reason']) ? trim((string) $data['edit_reason']) : '';
            if ($tx->status === 'approved' && mb_strlen($editReason) < 3) {
                throw new InvalidArgumentException('Alasan koreksi/edit wajib diisi (minimal 3 karakter) untuk transaksi yang sudah disetujui.');
            }

            $oldWalletId = $tx->wallet_id;
            $newWalletId = !empty($data['wallet_id']) ? (string) $data['wallet_id'] : $oldWalletId;

            if (!empty($data['new_wallet_title']) && trim((string) $data['new_wallet_title']) !== '') {
                $targetWallet = self::findOrCreateWallet($tx->division_id, trim((string) $data['new_wallet_title']), $actor);
                $newWalletId = $targetWallet->id;
            }

            // Lock wallets secara terurut untuk menghindari deadlock
            $walletIdsToLock = array_values(array_unique([$oldWalletId, $newWalletId]));
            sort($walletIdsToLock);
            $lockedWallets = DivisionWallet::whereIn('id', $walletIdsToLock)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if (!$lockedWallets->has($newWalletId)) {
                throw new InvalidArgumentException('Dompet alokasi tujuan tidak ditemukan.');
            }

            $targetWallet = $lockedWallets->get($newWalletId);
            if ((int) $targetWallet->division_id !== (int) $tx->division_id) {
                throw new AuthorizationException('Dompet alokasi tujuan harus berada di divisi yang sama.');
            }

            // Audit ringkas perubahan nilai untuk keterlacakan
            $changes = [];
            if ((float) $tx->amount != (float) $newAmount) {
                $changes[] = 'Nominal: Rp ' . number_format((float) $tx->amount, 0, ',', '.') . ' → Rp ' . number_format($newAmount, 0, ',', '.');
            }
            if ($tx->transaction_type !== $newType) {
                $changes[] = 'Tipe: ' . strtoupper($tx->transaction_type) . ' → ' . strtoupper($newType);
            }
            if ($oldWalletId !== $newWalletId) {
                $oldWalletTitle = $lockedWallets->get($oldWalletId)?->title ?? '-';
                $changes[] = "Dompet: {$oldWalletTitle} → {$targetWallet->title}";
            }
            if ($tx->transaction_date?->toDateString() !== $newDateObj->toDateString()) {
                $changes[] = 'Tanggal: ' . ($tx->transaction_date?->format('d/m/Y') ?? '-') . ' → ' . $newDateObj->format('d/m/Y');
            }

            $updatePayload = [
                'wallet_id' => $newWalletId,
                'transaction_type' => $newType,
                'amount' => $newAmount,
                'transaction_date' => $newDateObj->toDateString(),
                'description' => $newDescription,
                'reference_number' => $newReference,
            ];

            if (!empty($data['proof_attachment_path'])) {
                if ($tx->proof_attachment_path && $tx->proof_attachment_path !== $data['proof_attachment_path']) {
                    $oldProofToDelete = $tx->proof_attachment_path;
                }
                $updatePayload['proof_attachment_path'] = $data['proof_attachment_path'];
            }

            if (DivisionSavingTransaction::hasEditAuditColumns()) {
                $summaryText = !empty($changes) ? implode('; ', $changes) : 'Perubahan detail transaksi';
                $note = $editReason !== '' ? "{$editReason} ({$summaryText})" : $summaryText;
                $updatePayload['updated_by'] = $actor->id;
                $updatePayload['last_edited_at'] = Carbon::now();
                $updatePayload['last_edit_note'] = $note;
            }

            $tx->update($updatePayload);

            // Jika status 'approved', hitung ulang snapshot balance_before / balance_after & saldo dompet
            if ($tx->status === 'approved') {
                foreach ($walletIdsToLock as $wId) {
                    self::recalculateWalletTimeline($wId, true, $actor->id);
                }
            }

            return $tx->fresh(['wallet', 'creator', 'approver', 'editor']);
        });

        // Hapus bukti lama setelah DB transaction benar-benar commit
        if ($oldProofToDelete && Storage::disk('public')->exists($oldProofToDelete)) {
            Storage::disk('public')->delete($oldProofToDelete);
        }

        return $updatedTx;
    }

    /**
     * Self-healing: Rekonsiliasi saldo dompet terhadap riwayat mutasi yang berstatus 'approved'
     */
    public static function reconcileWallet(string $walletId): void
    {
        DB::transaction(function () use ($walletId) {
            self::recalculateWalletTimeline($walletId, false);
        });
    }

    /**
     * Rekap ringkasan keuangan untuk 1 divisi
     */
    public static function getDivisionSummary(int $divisionId, ?string $month = null): array
    {
        $monthDate = $month ? Carbon::parse($month . '-01') : now();
        $startOfMonth = $monthDate->copy()->startOfMonth()->toDateString();
        $endOfMonth = $monthDate->copy()->endOfMonth()->toDateString();

        $totalBalance = (float) DivisionWallet::where('division_id', $divisionId)
            ->where('is_active', true)
            ->sum('current_balance');

        $monthTransactions = DivisionSavingTransaction::where('division_id', $divisionId)
            ->where('status', 'approved')
            ->whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
            ->selectRaw("
                SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END) as total_credit,
                SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END) as total_debit
            ")
            ->first();

        $pendingStats = DivisionSavingTransaction::where('division_id', $divisionId)
            ->where('status', 'pending')
            ->selectRaw("
                COUNT(*) as pending_count,
                SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END) as pending_credit,
                SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END) as pending_debit
            ")
            ->first();

        $totalWalletsCount = DivisionWallet::where('division_id', $divisionId)
            ->where('is_active', true)
            ->count();

        return [
            'total_balance' => $totalBalance,
            'total_credit_month' => (float) ($monthTransactions?->total_credit ?? 0),
            'total_debit_month' => (float) ($monthTransactions?->total_debit ?? 0),
            'pending_count' => (int) ($pendingStats?->pending_count ?? 0),
            'pending_credit' => (float) ($pendingStats?->pending_credit ?? 0),
            'pending_debit' => (float) ($pendingStats?->pending_debit ?? 0),
            'total_wallets_count' => $totalWalletsCount,
            'period_label' => $monthDate->translatedFormat('F Y'),
        ];
    }

    /**
     * Rekap ringkasan keuangan global untuk seluruh divisi (Khusus Owner / Superadmin)
     */
    public static function getCompanySummary(?string $month = null): array
    {
        $monthDate = $month ? Carbon::parse($month . '-01') : now();
        $startOfMonth = $monthDate->copy()->startOfMonth()->toDateString();
        $endOfMonth = $monthDate->copy()->endOfMonth()->toDateString();

        $totalBalance = (float) DivisionWallet::where('is_active', true)->sum('current_balance');

        $monthTransactions = DivisionSavingTransaction::where('status', 'approved')
            ->whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
            ->selectRaw("
                SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END) as total_credit,
                SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END) as total_debit
            ")
            ->first();

        $pendingStats = DivisionSavingTransaction::where('status', 'pending')
            ->selectRaw("
                COUNT(*) as pending_count,
                SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END) as pending_credit,
                SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END) as pending_debit
            ")
            ->first();

        $totalWalletsCount = DivisionWallet::where('is_active', true)->count();
        $totalDivisionsCount = Division::count();

        return [
            'total_balance' => $totalBalance,
            'total_credit_month' => (float) ($monthTransactions?->total_credit ?? 0),
            'total_debit_month' => (float) ($monthTransactions?->total_debit ?? 0),
            'pending_count' => (int) ($pendingStats?->pending_count ?? 0),
            'pending_credit' => (float) ($pendingStats?->pending_credit ?? 0),
            'pending_debit' => (float) ($pendingStats?->pending_debit ?? 0),
            'total_wallets_count' => $totalWalletsCount,
            'total_divisions_count' => $totalDivisionsCount,
            'period_label' => $monthDate->translatedFormat('F Y'),
        ];
    }
}
