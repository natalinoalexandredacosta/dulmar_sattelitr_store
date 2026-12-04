<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashTransaction extends Model
{
    protected $fillable = [
        'type',
        'source',
        'category',
        'borrower_name',
        'loan_reference',
        'reference_id',
        'amount',
        'description',
        'approval_status',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'transaction_date',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'transaction_date' => 'date',
        'approved_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | CASH BALANCE
    |--------------------------------------------------------------------------
    */

    public static function totalIncome(): float
    {
        return (float) static::query()
            ->where('type', 'income')
            ->where('approval_status', 'approved')
            ->sum('amount');
    }

    public static function totalExpense(): float
    {
        return (float) static::query()
            ->where('type', 'expense')
            ->where('approval_status', 'approved')
            ->sum('amount');
    }

    public static function currentBalance(): float
    {
        return static::totalIncome()
            - static::totalExpense();
    }

    public static function totalPendingExpense(): float
    {
        return (float) static::query()
            ->where('type', 'expense')
            ->where('approval_status', 'pending')
            ->sum('amount');
    }

    public static function totalPendingIncome(): float
    {
        return (float) static::query()
            ->where('type', 'income')
            ->where('approval_status', 'pending')
            ->sum('amount');
    }

    /*
    |--------------------------------------------------------------------------
    | TRANSACTION TYPE
    |--------------------------------------------------------------------------
    */

    public function isIncome(): bool
    {
        return $this->type === 'income';
    }

    public function isExpense(): bool
    {
        return $this->type === 'expense';
    }

    /*
    |--------------------------------------------------------------------------
    | APPROVAL STATUS
    |--------------------------------------------------------------------------
    */

    public function isPending(): bool
    {
        return $this->approval_status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->approval_status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->approval_status === 'rejected';
    }

    /*
    |--------------------------------------------------------------------------
    | LOAN TRANSACTION
    |--------------------------------------------------------------------------
    */

    public function isLoan(): bool
    {
        return $this->category === 'Pinjaman Keluar';
    }

    public function isLoanRepayment(): bool
    {
        return $this->category === 'Pengembalian Pinjaman';
    }

    public function isLoanTransaction(): bool
    {
        return $this->isLoan()
            || $this->isLoanRepayment();
    }

    /*
    |--------------------------------------------------------------------------
    | STOCK PURCHASE PAYMENT
    |--------------------------------------------------------------------------
    */

    /**
     * Pengeluaran otomatis dari Stok Masuk.
     */
    public function isStockPurchase(): bool
    {
        return $this->source === 'stock_purchase'
            && $this->isExpense();
    }

    /**
     * Pengeluaran manual dari Kas Inventory.
     */
    public function isManualExpense(): bool
    {
        return $this->source === 'manual_cash_out'
            && $this->isExpense();
    }

    /**
     * Kandidat referensi pembayaran sebelumnya.
     *
     * Kategori pembelian dan sisa alokasi pembayaran
     * wajib divalidasi kembali oleh controller.
     */
    public function isApprovedManualExpense(): bool
    {
        return $this->isManualExpense()
            && $this->isApproved()
            && !$this->isLoanTransaction()
            && (float) $this->amount > 0;
    }

    /**
     * Daftar kandidat pembayaran sebelumnya.
     */
    public function scopeApprovedManualExpenses($query)
    {
        return $query
            ->where('source', 'manual_cash_out')
            ->where('type', 'expense')
            ->where('approval_status', 'approved')
            ->where('amount', '>', 0)
            ->where(function ($query) {
                $query->whereNull('category')
                    ->orWhereNotIn('category', [
                        'Pinjaman Keluar',
                        'Pengembalian Pinjaman',
                    ]);
            });
    }

    /*
    |--------------------------------------------------------------------------
    | MANUAL TRANSACTION
    |--------------------------------------------------------------------------
    */

    public function isManual(): bool
    {
        return in_array(
            $this->source,
            [
                'opening_balance',
                'manual_cash_in',
                'manual_cash_out',
                'loan_out',
                'loan_repayment',
            ],
            true
        );
    }

    public function isEditableManualIncome(): bool
    {
        return in_array(
            $this->source,
            [
                'opening_balance',
                'manual_cash_in',
            ],
            true
        ) && $this->type === 'income';
    }

    /*
    |--------------------------------------------------------------------------
    | EDIT PERMISSION
    |--------------------------------------------------------------------------
    */

    public function canEdit(): bool
    {
        if (!$this->isManual()) {
            return false;
        }

        if ($this->isRejected()) {
            return false;
        }

        if ($this->isEditableManualIncome()) {
            return true;
        }

        return $this->isPending();
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE PERMISSION
    |--------------------------------------------------------------------------
    */

    public function canDelete(): bool
    {
        if (!$this->isManual()) {
            return false;
        }

        if ($this->isRejected()) {
            return false;
        }

        if (
            $this->source === 'opening_balance'
            && $this->type === 'income'
        ) {
            return true;
        }

        if (
            $this->source === 'manual_cash_in'
            && $this->type === 'income'
        ) {
            return false;
        }

        return $this->isPending();
    }
}