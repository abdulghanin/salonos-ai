<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffWorkingHour extends Model
{
    protected $table = 'staff_working_hours';

    protected $fillable = [
        'user_id', 'company_id', 'day_of_week', 'start_time', 'end_time', 'is_off',
    ];

    protected $casts = [
        'is_off' => 'boolean',
    ];

    public const DAYS = [
        0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday',
        4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
