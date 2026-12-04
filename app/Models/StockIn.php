<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockIn extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'supplier_id',
        'quantity',
        'transaction_date',
        'notes',
        'payment_method',
        'cash_transaction_id',
        'purchase_amount',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'purchase_amount' => 'decimal:2',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * Referensi pembayaran sebelumnya
     * dari Kas Inventory.
     */
    public function cashTransaction()
    {
        return $this->belongsTo(
            CashTransaction::class,
            'cash_transaction_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PAYMENT METHOD
    |--------------------------------------------------------------------------
    */

    /**
     * Barang sudah dibayar sebelumnya.
     */
    public function isPrepaid(): bool
    {
        return $this->payment_method === 'prepaid';
    }

    /**
     * Barang memerlukan pengeluaran kas baru.
     * Termasuk transaksi lama tanpa payment_method.
     */
    public function requiresNewPayment(): bool
    {
        return $this->payment_method === 'new_payment'
            || $this->payment_method === null;
    }
}