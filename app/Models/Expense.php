<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Expense extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'expense_category_id',
        'expense_date',
        'amount',
        'description',
        'receipt_path',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['amount', 'description', 'expense_date'])
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn(string $eventName) => "تم " . match($eventName) {
                'created' => 'إنشاء',
                'updated' => 'تحديث',
                'deleted' => 'حذف',
            } . " مصروف")
            ->dontSubmitEmptyLogs();
    }
    
    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }
}