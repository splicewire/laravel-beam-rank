<?php

declare(strict_types=1);

namespace Splicewire\Beam\Rank\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.rank/models` — the model-binding seam (see {@see BeamRankSection}).
 */
class BeamRankModelsConfig extends Data
{
    public function __construct(
        #[Title('Tree model'), Description('Fully-qualified Eloquent class bound as the rank tree. A host subclasses the default and points this at its own class.'), ConfigKey]
        public string $tree,
        #[Title('Rank model'), Description('Fully-qualified Eloquent class bound as the rank. A host subclasses the default and points this at its own class.'), ConfigKey]
        public string $rank,
    ) {
    }
}
