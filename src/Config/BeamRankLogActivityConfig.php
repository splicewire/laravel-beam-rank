<?php

declare(strict_types=1);

namespace Splicewire\Beam\Rank\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.rank/log_activity` — per-event ActivityLog gates for RankRecorder (see {@see BeamRankSection}).
 *
 * Each gate is read from an env var so a host can flip recording without a config republish. The raw
 * env value may arrive as a bool default or a string override, hence the `bool|string` declared type.
 */
class BeamRankLogActivityConfig extends Data
{
    public function __construct(
        #[Title('Toggle events'), Description('Record rank toggle events (the highest-volume class). Defaults off until pruning lands.'), ConfigKey(env: 'BEAM_RANK_LOG_TOGGLES')]
        public bool|string $toggle,
        #[Title('Rate events'), Description('Record scalar rate old-to-new diff events (low-volume, standalone product value). Defaults on.'), ConfigKey(env: 'BEAM_RANK_LOG_RATES')]
        public bool|string $rate,
    ) {
    }
}
