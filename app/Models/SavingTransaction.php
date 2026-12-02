<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Concerns\HasUlids;

class SavingTransaction extends Model
{
    use HasFactory, HasUlids;

    protected $fillable = [
        'user_id',
        'savings_id',
        'transaction_type',
        'mandatory_amount',
        'secondary_amount',
        'balance_mandatory',
        'balance_secondary',
        'reference_type',
        'reference_id',
        'description',
        'status',
        'period_month',
        'approved_by',
        'approval_date',
        'rejection_reason',
        'transfer_proof',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'approval_date' => 'datetime',
        'mandatory_amount' => 'float',
        'secondary_amount' => 'float',
        'balance_mandatory' => 'float',
        'balance_secondary' => 'float',
    ];

    protected static function booted()
    {
        static::creating(function ($transaction) {
            if (self::hasPeriodMonthColumn() && empty($transaction->period_month)) {
                $transaction->period_month = self::detectPeriodMonthFromAttributes($transaction);
            }
        });

        static::created(function ($transaction) {
            self::syncSummary($transaction);
        });

        static::updated(function ($transaction) {
            self::syncSummary($transaction);
        });

        static::deleted(function ($transaction) {
            if ($transaction->transfer_proof && $transaction->reference_type !== 'saving_withdrawal' && \Illuminate\Support\Facades\Storage::disk('public')->exists($transaction->transfer_proof)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($transaction->transfer_proof);
            }
            self::syncSummary($transaction);
        });
    }

    public static function syncSummary($transaction)
    {
        if (!$transaction->user_id || !$transaction->savings_id) return;

        $depMan = self::where('user_id', $transaction->user_id)->where('savings_id', $transaction->savings_id)->where('status', 'approved')->where('transaction_type', 'deposit')->sum('mandatory_amount');
        $wdMan = self::where('user_id', $transaction->user_id)->where('savings_id', $transaction->savings_id)->where('status', 'approved')->where('transaction_type', 'withdrawal')->sum('mandatory_amount');
        
        $depSec = self::where('user_id', $transaction->user_id)->where('savings_id', $transaction->savings_id)->where('status', 'approved')->where('transaction_type', 'deposit')->sum('secondary_amount');
        $wdSec = self::where('user_id', $transaction->user_id)->where('savings_id', $transaction->savings_id)->where('status', 'approved')->where('transaction_type', 'withdrawal')->sum('secondary_amount');

        \App\Models\SavingSummary::updateOrCreate(
            [
                'user_id' => $transaction->user_id,
                'savings_id' => $transaction->savings_id,
            ],
            [
                'total_mandatory' => max(0, $depMan - $wdMan),
                'total_secondary' => max(0, $depSec - $wdSec),
            ]
        );
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function masterSaving()
    {
        return $this->belongsTo(Saving::class, 'savings_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function savingWithdrawal()
    {
        return $this->belongsTo(SavingWithdrawal::class, 'reference_id');
    }

    public function getEffectiveTransferProofAttribute(): ?string
    {
        if (!empty($this->transfer_proof)) {
            return $this->transfer_proof;
        }

        if ($this->reference_type === 'saving_withdrawal' && $this->relationLoaded('savingWithdrawal') && $this->savingWithdrawal) {
            return $this->savingWithdrawal->transfer_proof;
        }

        if ($this->reference_type === 'saving_withdrawal' && $this->reference_id) {
            return $this->savingWithdrawal?->transfer_proof;
        }

        return null;
    }

    public function getEffectiveTransferProofUrlAttribute(): ?string
    {
        $proof = $this->effective_transfer_proof;
        if (!$proof) {
            return null;
        }
        $base = '';
        try {
            if (function_exists('request') && request()) {
                $base = request()->getBasePath() ?: '';
            }
        } catch (\Throwable $e) {}
        return $base . '/storage/' . ltrim($proof, '/');
    }

    public static function hasPeriodMonthColumn(): bool
    {
        try {
            return \Illuminate\Support\Facades\Schema::hasColumn('saving_transactions', 'period_month');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function detectPeriodMonthFromAttributes($transaction): ?string
    {
        if (!empty($transaction->description) && preg_match('/(?:Payroll|Periode)\s+(\d{4}-\d{2})/i', $transaction->description, $matches)) {
            return $matches[1];
        }

        if ($transaction->reference_type === 'payroll' && !empty($transaction->reference_id)) {
            $pm = Payroll::where('id', $transaction->reference_id)->value('period_month');
            if ($pm) {
                return $pm;
            }
        }

        if (in_array($transaction->reference_type, ['loan_installment', 'loan_installment_pool'], true) && !empty($transaction->reference_id)) {
            $inst = LoanInstallment::with('payroll')->find($transaction->reference_id);
            if ($inst?->payroll?->period_month) {
                return $inst->payroll->period_month;
            }
        }

        return null;
    }

    public function getEffectivePeriodMonthAttribute(): ?string
    {
        if (!empty($this->period_month)) {
            return $this->period_month;
        }

        if (!empty($this->description) && preg_match('/(?:Payroll|Periode)\s+(\d{4}-\d{2})/i', $this->description, $matches)) {
            return $matches[1];
        }

        return $this->created_at ? \Carbon\Carbon::parse($this->created_at)->format('Y-m') : null;
    }

    public function scopeForEffectiveMonth($query, string $ym)
    {
        try {
            $date = \Carbon\Carbon::createFromFormat('Y-m', $ym);
            $start = $date->copy()->startOfMonth()->format('Y-m-d H:i:s');
            $end = $date->copy()->endOfMonth()->format('Y-m-d H:i:s');

            if (!self::hasPeriodMonthColumn()) {
                return $query->whereBetween('created_at', [$start, $end]);
            }

            return $query->where(function ($q) use ($ym, $start, $end) {
                $q->where('period_month', $ym)
                  ->orWhere(function ($sub) use ($start, $end) {
                      $sub->whereNull('period_month')
                          ->whereBetween('created_at', [$start, $end]);
                  });
            });
        } catch (\Throwable $e) {
            return $query;
        }
    }

    public function scopeEffectiveUpToMonth($query, string $ym)
    {
        try {
            $end = \Carbon\Carbon::createFromFormat('Y-m', $ym)->endOfMonth()->format('Y-m-d H:i:s');

            if (!self::hasPeriodMonthColumn()) {
                return $query->where('created_at', '<=', $end);
            }

            return $query->where(function ($q) use ($ym, $end) {
                $q->where(function ($pm) use ($ym) {
                    $pm->whereNotNull('period_month')
                       ->where('period_month', '<=', $ym);
                })->orWhere(function ($sub) use ($end) {
                    $sub->whereNull('period_month')
                        ->where('created_at', '<=', $end);
                });
            });
        } catch (\Throwable $e) {
            return $query;
        }
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }
}
