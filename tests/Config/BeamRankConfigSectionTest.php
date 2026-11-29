<?php

namespace Splicewire\Beam\Rank\Tests\Config;

use ReflectionProperty;
use Schemastud\DataSchemas\Migration\AcceptanceGate;
use Splicewire\Beam\Config\Attributes\ConfigKey;
use Splicewire\Beam\Config\ConfigSectionCoverage;
use Splicewire\Beam\Config\ConfigSectionRegistry;
use Splicewire\Beam\Config\ConfigSectionSchema;
use Splicewire\Beam\Enums\ConfigEffect;
use Splicewire\Beam\Enums\ConfigTier;
use Splicewire\Beam\Rank\Config\BeamRankLogActivityConfig;
use Splicewire\Beam\Rank\Config\BeamRankModelsConfig;
use Splicewire\Beam\Rank\Config\BeamRankResourcesConfig;
use Splicewire\Beam\Rank\Config\BeamRankScalesConfig;
use Splicewire\Beam\Rank\Config\BeamRankScalesRankConfig;
use Splicewire\Beam\Rank\Config\BeamRankSection;

/**
 * ADR-0245 Config Section for `beam.rank`, the declared shape of config/beam/rank.php. Eleven leaf
 * keys across four nested groups (models, resources, scales, log_activity) plus three scalars
 * (root_name, register_resources, api_root) — all host-ceilinged, deploy-effect, not secret. The two
 * log_activity gates additionally record their env vars.
 *
 * CLASS-BASED on purpose: this test extends {@see ConfigTestCase} (which boots beam-core +
 * data-schemas on top of the shared harness). Pest's `uses(TestCase::class)->in('.')` binds only
 * closure tests, so it leaves this class alone — the shared harness and every other rank test stay
 * on the lean provider set.
 */
final class BeamRankConfigSectionTest extends ConfigTestCase
{
    public function test_registers_the_section_for_its_root_with_owner_and_shipped_config_file(): void
    {
        $registered = app(ConfigSectionRegistry::class)->get('beam.rank');

        expect($registered)->not->toBeNull()
            ->and($registered->section)->toBe(BeamRankSection::class)
            ->and($registered->owner)->toBe('splicewire/laravel-beam-rank')
            ->and(realpath((string) $registered->packageFile))->toBe(realpath(__DIR__.'/../../config/beam/rank.php'));
    }

    public function test_covers_every_shipped_key_and_leaves_no_draft_copy(): void
    {
        expect(ConfigSectionCoverage::uncovered(BeamRankSection::class, config('beam.rank')))->toBe([])
            ->and(ConfigSectionCoverage::drafts(BeamRankSection::class))->toBe([]);
    }

    public function test_accepts_the_shipped_config_and_a_host_override_through_the_acceptance_gate(): void
    {
        $schema = app(ConfigSectionSchema::class)->for(BeamRankSection::class);
        $gate = app(AcceptanceGate::class);

        // Snapshot the repository up front; the override below must prove it mutates only a copy.
        // (The harness pins register_resources, so derive the override from the live value rather
        // than hard-coding the shipped default.)
        $before = config('beam.rank');
        $config = $before;
        expect($gate->accepts($config, $schema))->toBeTrue();

        // A host remounts the resources elsewhere, widens the rank scale, flips the route-registration
        // monolith flag, and opts into toggle logging.
        $config['resources']['group_prefix'] = 'api';
        $config['scales']['rank']['max'] = 100;
        $config['register_resources'] = ! ($before['register_resources'] ?? false);
        $config['log_activity']['toggle'] = true;
        expect(ConfigSectionCoverage::uncovered(BeamRankSection::class, $config))->toBe([])
            ->and($gate->accepts($config, $schema))->toBeTrue();

        // Mutating the local copy does not touch the config repository.
        expect(config('beam.rank'))->toBe($before);
    }

    public function test_declares_every_key_host_ceilinged_deploy_effect_and_not_secret(): void
    {
        // Non-vacuous: keyDeclaration() falls back to a default ConfigKey, so first prove each
        // attribute is actually declared on its promoted property.
        foreach ([
            [BeamRankSection::class, 'models'],
            [BeamRankSection::class, 'root_name'],
            [BeamRankSection::class, 'register_resources'],
            [BeamRankSection::class, 'api_root'],
            [BeamRankSection::class, 'resources'],
            [BeamRankSection::class, 'scales'],
            [BeamRankSection::class, 'log_activity'],
            [BeamRankModelsConfig::class, 'tree'],
            [BeamRankModelsConfig::class, 'rank'],
            [BeamRankResourcesConfig::class, 'group_prefix'],
            [BeamRankResourcesConfig::class, 'middleware'],
            [BeamRankScalesConfig::class, 'rank'],
            [BeamRankScalesRankConfig::class, 'min'],
            [BeamRankScalesRankConfig::class, 'max'],
            [BeamRankLogActivityConfig::class, 'toggle'],
            [BeamRankLogActivityConfig::class, 'rate'],
        ] as [$class, $property]) {
            expect((new ReflectionProperty($class, $property))->getAttributes(ConfigKey::class))->toHaveCount(1);
        }

        foreach ([
            ['models'], ['models', 'tree'], ['models', 'rank'],
            ['root_name'],
            ['register_resources'],
            ['api_root'],
            ['resources'], ['resources', 'group_prefix'], ['resources', 'middleware'],
            ['scales'], ['scales', 'rank'], ['scales', 'rank', 'min'], ['scales', 'rank', 'max'],
            ['log_activity'], ['log_activity', 'toggle'], ['log_activity', 'rate'],
        ] as $segments) {
            $key = BeamRankSection::keyDeclaration($segments);

            expect($key->ceiling)->toBe(ConfigTier::Host)
                ->and($key->effect)->toBe(ConfigEffect::Deploy)
                ->and($key->secret)->toBeFalse();
        }

        // The two log_activity gates record their env vars.
        expect(BeamRankSection::keyDeclaration(['log_activity', 'toggle'])->env)->toBe('BEAM_RANK_LOG_TOGGLES')
            ->and(BeamRankSection::keyDeclaration(['log_activity', 'rate'])->env)->toBe('BEAM_RANK_LOG_RATES');

        $schema = app(ConfigSectionSchema::class)->for(BeamRankSection::class);

        expect($schema['properties']['register_resources']['x-beam-config'])->toMatchArray(['ceiling' => 'host', 'effect' => 'deploy', 'secret' => false])
            ->and($schema['properties']['register_resources']['type'])->toBe('boolean')
            ->and($schema['properties']['api_root']['type'])->toBe('string');

        $resources = $schema['$defs']['BeamRankResourcesConfig']['properties'];
        expect($resources['group_prefix']['type'])->toBe('string')
            ->and($resources['middleware']['type'])->toBe('array')
            ->and($resources['middleware']['items']['type'])->toBe('string');

        $bounds = $schema['$defs']['BeamRankScalesRankConfig']['properties'];
        expect($bounds['min']['type'])->toBe('integer')
            ->and($bounds['max']['type'])->toBe('integer');
    }
}
