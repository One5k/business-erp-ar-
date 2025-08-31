<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Product extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'name',
        'description',
        'type',
        'purchase_price',
        'sale_price',
        'quantity',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'sale_price', 'purchase_price', 'quantity'])
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn(string $eventName) => "تم " . match($eventName) {
                'created' => 'إنشاء',
                'updated' => 'تحديث',
                'deleted' => 'حذف',
            } . " منتج/خدمة")
            ->dontSubmitEmptyLogs();
    }
}