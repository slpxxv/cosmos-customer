<?php

declare(strict_types=1);

namespace Cosmos\Customer\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Persistence model of a customer; also the model behind the "customer" guard.
 *
 * @property int $id
 * @property int $group_id
 * @property string $name
 * @property string $email
 * @property bool $is_active
 */
final class CustomerRecord extends Authenticatable
{
    protected $table = 'customers';

    protected $fillable = ['group_id', 'name', 'email', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['is_active' => 'boolean', 'password' => 'hashed'];

    public function group(): BelongsTo
    {
        return $this->belongsTo(CustomerGroupRecord::class, 'group_id');
    }
}
