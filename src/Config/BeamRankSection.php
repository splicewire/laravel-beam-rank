<?php

declare(strict_types=1);

namespace Splicewire\Beam\Rank\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Splicewire\Beam\Config\Attributes\ConfigKey;
use Splicewire\Beam\Config\Attributes\ConfigRoot;
use Splicewire\Beam\Config\ConfigSection;

/**
 * The `beam.rank` Config Section (ADR-0245): the declared shape of config/beam/rank.php.
 *
 * Every key is host-ceilinged, deploy-effect wiring — the model-binding seam, the mounted resource
 * surface, the default scale bounds, and the activity-log gates. None is a secret; the two
 * log_activity gates additionally record their env vars. Nested groups (models, resources, scales,
 * log_activity) are declared as their own config objects.
 */
#[ConfigRoot(root: 'beam.rank', title: 'Beam rank', description: 'How likes, follows, blocks and scored ranks work here: the models that store them, where their routes mount, the default score range, and which of them are written to the activity log.')]
class BeamRankSection extends ConfigSection
{
    public function __construct(
        #[Title('Models'), Description('Host-overridable model bindings (the model-binding seam): the tree and rank Eloquent classes the actions and resources resolve through. A host subclasses these and points the config at its own class.'), ConfigKey]
        public BeamRankModelsConfig $models,
        #[Title('Root tree name'), Description('Name of the auto-provisioned per-user root tree. Bare ranks (tree_id null) are the ungrouped list; this root tree is the parent for named trees.'), ConfigKey]
        public string $root_name,
        #[Title('Register resources'), Description('When true, mount the rank-trees/ranks particle resources. A host that wires them itself, or a headless site, sets false.'), ConfigKey]
        public bool $register_resources,
        #[Title('API root'), Description('The package API root (ADR-0243): RankRoutes::mount() registers here, inside the host boundary.'), ConfigKey]
        public string $api_root,
        #[Title('Resources route group'), Description('Route group (prefix and middleware) for the mounted resource surface, following host convention.'), ConfigKey]
        public BeamRankResourcesConfig $resources,
        #[Title('Scale bounds'), Description('Default min and max bounds for the built-in rank scalar type, as shipped, used when a caller passes no explicit bounds; a scale is a translation capability on the Ranks action, never a row-level invariant.'), ConfigKey]
        public BeamRankScalesConfig $scales,
        #[Title('Activity logging'), Description('Per-event-class ActivityLog gates for RankRecorder. Toggle events default off (highest-volume class, no pruning yet); scalar rate diffs default on (low-volume, standalone product value).'), ConfigKey]
        public BeamRankLogActivityConfig $log_activity,
    ) {
    }
}
