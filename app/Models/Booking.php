<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    protected $table = 'bookings';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'user_id',
        'room_id',
        'tanggal',
        'start_time',
        'end_time',
        'activity_description',
        'pic_name',
        'pic_division',
        'status',
        'decision_reason',
        'inspection_note',
        'decided_by',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'user_id' => 'integer',
            'room_id' => 'integer',
            'decided_by' => 'integer',
            'tanggal' => 'date',
            'decided_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function proofs(): HasMany
    {
        return $this->hasMany(BookingProof::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public const FACILITY_MODIFIABLE_STATUSES = [
        'Menunggu',
    ];

    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class, 'booking_facility', 'booking_id', 'facility_id');
    }

    public function allowsFacilityModification(): bool
    {
        return in_array($this->status, self::FACILITY_MODIFIABLE_STATUSES, true);
    }

    public function canModifyFacilitiesBy(?User $user): bool
    {
        if (! $user || ! $user->isUnit()) {
            return false;
        }

        return (int) $this->user_id === (int) $user->id
            && $this->allowsFacilityModification();
    }
}