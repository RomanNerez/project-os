<?php

namespace App\Containers\AppSection\Release\UI\API\Transformers;

use App\Containers\AppSection\Release\Models\Release;
use App\Ship\Parents\Transformers\Transformer as ParentTransformer;

final class ReleaseTransformer extends ParentTransformer
{
    /**
     * @return array<string, mixed>
     */
    public function transform(Release $item): array
    {
        return [
            'id' => $item->id,
            'version' => $item->version,
            'body' => $item->body,
            'published_at' => $item->published_at?->toIso8601String(),
            'created_at' => $item->created_at?->toIso8601String(),
            'updated_at' => $item->updated_at?->toIso8601String(),
        ];
    }
}
