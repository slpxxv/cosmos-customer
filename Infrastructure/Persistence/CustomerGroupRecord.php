<?php

declare(strict_types=1);

namespace Cosmos\Customer\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 */
final class CustomerGroupRecord extends Model
{
    protected $table = 'customer_groups';

    protected $fillable = ['code', 'name'];

    public function customers(): HasMany
    {
        return $this->hasMany(CustomerRecord::class, 'group_id');
    }
}
