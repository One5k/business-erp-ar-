<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Contracts\Activity;

class Customer extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = ['name', 'email', 'phone', 'address'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'phone'])
            ->logOnlyDirty()
            ->setDescriptionForEvent(function(string $eventName) {
                $eventNameAr = match($eventName) {
                    'created' => 'بإنشاء',
                    'updated' => 'بتحديث',
                    'deleted' => 'بحذف',
                };
                // "قام بتحديث العميل: اسم العميل"
                return "قام {$eventNameAr} العميل";
            })
            ->dontSubmitEmptyLogs();
    }
}