<?php

declare(strict_types=1);

namespace Cosmos\Customer\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Persistence model of a customer; also the model behind the "customer" guard.
 * An application may extend it and name its own class in auth.providers.customers.model.
 *
 * @property int $id
 * @property string $public_id
 * @property int $group_id
 * @property string $name
 * @property string $email
 * @property ?Carbon $email_verified_at
 * @property bool $is_active
 */
class CustomerRecord extends Authenticatable
{
    protected $table = 'customers';

    protected $fillable = ['group_id', 'name', 'email', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['is_active' => 'boolean', 'password' => 'hashed', 'email_verified_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(function (self $customer): void {
            $customer->public_id ??= (string) Str::uuid7();
        });
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(CustomerGroupRecord::class, 'group_id');
    }
}
