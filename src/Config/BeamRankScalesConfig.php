<?php

declare(strict_types=1);

namespace Splicewire\Beam\Rank\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.rank/scales` — default min/max bounds for the built-in `rank` scalar type, as shipped
 * (see {@see BeamRankSection}).
 *
 * The shipped config declares the `rank` bounds; this section covers that built-in type.
 */
class BeamRankScalesConfig extends Data
{
    public function __construct(
        #[Title('Rank type bounds'), Description('Default min/max bounds for the built-in rank scalar type.'), ConfigKey]
        public BeamRankScalesRankConfig $rank,
    ) {
    }
}
