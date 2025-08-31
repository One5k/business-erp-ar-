<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Invoice extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    protected $fillable = [
        'customer_id',
        'original_invoice_id',
        'invoice_number',
        'type',
        'invoice_date',
        'due_date',
        'subtotal',
        'discount_value',
        'tax_value',
        'total',
        'paid_amount',
        'status',
        'notes',
        'sent_at',
        'voided_at',
        'void_reason',
        'source',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'due_date' => 'date',
        'sent_at' => 'datetime',
        'voided_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'discount_value' => 'decimal:2',
        'tax_value' => 'decimal:2',
        'total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
    ];

    // العلاقات
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    // العلاقة مع الفاتورة الأصلية (للـ credit notes)
    public function originalInvoice()
    {
        return $this->belongsTo(Invoice::class, 'original_invoice_id');
    }

    // العلاقة مع الـ credit notes المرتبطة بهذه الفاتورة
    public function creditNotes()
    {
        return $this->hasMany(Invoice::class, 'original_invoice_id')->where('type', 'credit_note');
    }

    // Scopes للاستعلامات
    public function scopeInvoices($query)
    {
        return $query->where('type', 'invoice');
    }

    public function scopeCreditNotes($query)
    {
        return $query->where('type', 'credit_note');
    }

    public function scopeDebitNotes($query)
    {
        return $query->where('type', 'debit_note');
    }

    // دوال التحقق من الحالة
    public function isDraft()
    {
        return $this->status === 'draft';
    }

    public function isSent()
    {
        return in_array($this->status, ['sent', 'paid', 'partial', 'overdue']);
    }

    public function isPaid()
    {
        return $this->status === 'paid';
    }

    public function isVoid()
    {
        return $this->status === 'void';
    }

    public function isCancelled()
    {
        return $this->status === 'cancelled';
    }

    // هل يمكن تعديل الفاتورة؟
    public function canBeEdited()
    {
        return $this->isDraft() && $this->paid_amount == 0;
    }

    // هل يمكن حذف الفاتورة؟ (soft delete فقط)
    public function canBeDeleted()
    {
        return $this->isDraft() && $this->paid_amount == 0 && !$this->isSent();
    }

    // هل يمكن إلغاء الفاتورة؟
    public function canBeVoided()
    {
        return $this->isSent() && !$this->isVoid() && !$this->isCancelled();
    }

    // دالة إرسال الفاتورة
    public function markAsSent()
    {
        if ($this->isDraft()) {
            $this->update([
                'status' => 'sent',
                'sent_at' => now(),
            ]);
        }
    }

    // دالة إلغاء الفاتورة
    public function markAsVoid($reason = null)
    {
        if ($this->canBeVoided()) {
            // إرجاع المخزون
            foreach ($this->items as $item) {
                if ($item->product->type === 'product') {
                    $item->product->increment('quantity', $item->quantity);
                }
            }

            $this->update([
                'status' => 'void',
                'voided_at' => now(),
                'void_reason' => $reason,
            ]);
        }
    }

    // حساب المبلغ المتبقي
    public function getRemainingAmountAttribute()
    {
        return $this->total - $this->paid_amount;
    }

    // Activity Log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn(string $eventName) => "تم {$eventName} الفاتورة");
    }
}
