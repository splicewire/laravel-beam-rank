<?php

declare(strict_types=1);

namespace Splicewire\Beam\Rank\Config;

use Schemastud\DataSchemas\Attributes\ArrayItems;
use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.rank/resources` — the mounted resource route group (see {@see BeamRankSection}).
 */
class BeamRankResourcesConfig extends Data
{
    public function __construct(
        #[Title('Group prefix'), Description('Route prefix the rank-trees/ranks resources mount under.'), ConfigKey]
        public string $group_prefix,
        #[Title('Middleware'), Description('Middleware stack applied to the mounted resource route group.'), ConfigKey, ArrayItems('string')]
        public array $middleware,
    ) {
    }
}
