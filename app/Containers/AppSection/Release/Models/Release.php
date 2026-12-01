<?php

namespace App\Containers\AppSection\Release\Models;

use App\Ship\Parents\Models\Model as ParentModel;
use Carbon\CarbonImmutable;

/**
 * @property int $id
 * @property string $version
 * @property string $body
 * @property CarbonImmutable|null $published_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
final class Release extends ParentModel
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'version',
        'body',
        'published_at',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'published_at' => 'immutable_datetime',
    ];
}
