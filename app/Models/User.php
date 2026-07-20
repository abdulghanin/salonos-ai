<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'company_id', 'branch_id', 'name', 'email', 'phone',
        'password', 'avatar', 'is_active', 'last_login_at', 'last_login_ip',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function staffProfile(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(StaffProfile::class);
    }

    public function workingHours(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StaffWorkingHour::class)->orderBy('day_of_week');
    }

    public function timeOff(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StaffTimeOff::class)->orderByDesc('starts_at');
    }

    public function qualifiedServices(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }

    public function appointments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * A "staff" user is any non-Customer user that belongs to a company —
     * i.e. someone who might show up on a schedule or a booking, as
     * opposed to a Customer account or the global Super Admin.
     */
    public function isStaff(): bool
    {
        return ! is_null($this->company_id) && ! $this->hasRole('Customer');
    }

    /**
     * A global platform user: no company at all.
     */
    public function isSuperAdmin(): bool
    {
        return is_null($this->company_id) && $this->hasRole('Super Admin');
    }

    public function isCompanyAdmin(): bool
    {
        return ! is_null($this->company_id) && $this->hasRole('Company Admin');
    }

    /**
     * Whether this user is allowed to operate within the given company's
     * data. Super Admins can touch any company; everyone else is locked
     * to their own company_id.
     */
    public function hasCompanyAccess(int $companyId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return (int) $this->company_id === $companyId;
    }
}
