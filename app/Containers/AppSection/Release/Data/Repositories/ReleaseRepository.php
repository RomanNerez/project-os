<?php

namespace App\Containers\AppSection\Release\Data\Repositories;

use App\Containers\AppSection\Release\Models\Release;
use App\Ship\Parents\Repositories\Repository as ParentRepository;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * @template TModel of Release
 *
 * @extends ParentRepository<TModel>
 *
 * @method bool exists()
 */
final class ReleaseRepository extends ParentRepository
{
    /**
     * Published releases newer than the moment the user last saw them; all published ones when never seen.
     */
    public function scopeUnseenSince(CarbonInterface|null $seenAt): static
    {
        $this->scopeQuery(static fn (Builder|Release $query): Builder => $query
            ->whereNotNull('published_at')
            ->when(null !== $seenAt, static fn (Builder $q): Builder => $q->where('published_at', '>', $seenAt)));

        return $this;
    }
}
