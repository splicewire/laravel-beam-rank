<?php

declare(strict_types=1);

namespace Splicewire\Beam\Rank\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.rank/scales/rank` — the min/max bounds for the rank scalar type (see {@see BeamRankSection}).
 */
class BeamRankScalesRankConfig extends Data
{
    public function __construct(
        #[Title('Minimum'), Description('Lower bound applied when a caller passes no explicit minimum for the rank type.'), ConfigKey]
        public int $min,
        #[Title('Maximum'), Description('Upper bound applied when a caller passes no explicit maximum for the rank type.'), ConfigKey]
        public int $max,
    ) {
    }
}
