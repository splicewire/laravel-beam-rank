<?php

namespace Splicewire\Beam\Rank\Tests\Config;

use Schemastud\DataSchemas\LaravelDataSchemasServiceProvider;
use Schemastud\DataSchemas\Migration\AcceptanceGate;
use Splicewire\Beam\BeamServiceProvider;
use Splicewire\Beam\Config\ConfigSectionRegistry;
use Splicewire\Beam\Config\ConfigSectionSchema;
use Splicewire\Beam\Rank\Tests\TestCase;

/**
 * The `beam.rank` Config Section test needs two providers the package's shared harness deliberately
 * omits: beam-core (binds {@see ConfigSectionRegistry}) and data-schemas
 * (binds the Generator that {@see ConfigSectionSchema} and the
 * {@see AcceptanceGate} resolve through).
 *
 * Booting them HERE — scoped to tests/Config via Pest's more-specific `uses()->in('Config')` — keeps
 * the shared {@see TestCase}, and every existing rank test, untouched. `register_resources` stays
 * false (inherited from the parent's defineEnvironment), so beam-core boots without the particle
 * route-macro path the shared harness was written to avoid.
 */
abstract class ConfigTestCase extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            ...parent::getPackageProviders($app),
            BeamServiceProvider::class,
            LaravelDataSchemasServiceProvider::class,
        ];
    }
}
