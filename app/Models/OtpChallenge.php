<?php

namespace App\Models;

use App\Domain\Otp\OtpPurpose;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One issued one-time passcode. Only a keyed hash of the code is stored.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $mobile E.164
 * @property OtpPurpose $purpose
 * @property string $code_hash
 * @property CarbonInterface $expires_at
 * @property int $attempts
 * @property CarbonInterface|null $consumed_at
 * @property CarbonInterface|null $invalidated_at
 * @property CarbonInterface $last_sent_at
 * @property string|null $ip_address
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read User|null $user
 */
#[Fillable(['user_id', 'mobile', 'purpose', 'code_hash', 'expires_at', 'attempts', 'consumed_at', 'invalidated_at', 'last_sent_at', 'ip_address'])]
#[Hidden(['code_hash'])]
class OtpChallenge extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Challenges for one mobile number and purpose.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeForMobile(Builder $query, string $mobileE164, OtpPurpose $purpose): void
    {
        $query->where('mobile', $mobileE164)->where('purpose', $purpose->value);
    }

    /**
     * Challenges that were neither used nor invalidated (they may still have expired).
     *
     * @param  Builder<$this>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('consumed_at')->whereNull('invalidated_at');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purpose' => OtpPurpose::class,
            'expires_at' => 'datetime',
            'attempts' => 'integer',
            'consumed_at' => 'datetime',
            'invalidated_at' => 'datetime',
            'last_sent_at' => 'datetime',
        ];
    }
}
