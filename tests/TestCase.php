<?php

namespace Splicewire\Beam\Rank\Tests;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;
use Rushing\PermissionCascade\PermissionCascadeServiceProvider;
use Spatie\Activitylog\ActivitylogServiceProvider;
use Spatie\LaravelData\LaravelDataServiceProvider;
use Spatie\LaravelData\Mappers\CamelCaseMapper;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionServiceProvider;
use Splicewire\Beam\Facades\Beam;
use Splicewire\Beam\Rank\BeamRankServiceProvider;
use Splicewire\Beam\Rank\Tests\Fixtures\Song;
use Splicewire\Beam\Rank\Tests\Fixtures\User;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        // Fixture and third-party models only. `rank` / `rank_tree` are registered by
        // BeamRankServiceProvider, the package that owns them; aliasing them here as well would let
        // the harness stand in for the provider and hide a missing alias (MorphAliasTest).
        // enforceMorphMap MERGES, so the provider's aliases stay in the strict map.
        Relation::enforceMorphMap([
            'user' => User::class,
            'song' => Song::class,
            'role' => Role::class,
        ]);

        $this->createSpatieSchema();
        $this->createFixtureSchema();
    }

    protected function getPackageProviders($app): array
    {
        return [
            PermissionServiceProvider::class,
            PermissionCascadeServiceProvider::class,
            ActivitylogServiceProvider::class,

            // Testbench does NOT auto-discover: a package harness boots exactly what this method
            // names, while `src/` freely imports anything it can autoload. beam-rank reaches
            // `spatie/laravel-data` and declares five Data classes with it, but without this line
            // `config('data')` is NULL inside this suite and every `::validateAndCreate()` fatals
            // with `Trying to access array offset on null` before it can be asserted on — a FATAL,
            // not a failure. Measured here before the fix (`config('data') === null` true).
            // api-surface-coherence tickets 84/85.
            LaravelDataServiceProvider::class,

            BeamRankServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $c = $app['config'];
        $c->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $c->set('database.default', 'testing');
        $c->set('database.connections.testing', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $c->set('auth.providers.users.model', User::class);
        $c->set('permission-cascade.user_model', User::class);
        // Single-tenant test: teams off; the package migrations are Postgres-guarded (schema is hand-built below).
        $c->set('permission-cascade.manage_spatie_teams', false);
        $c->set('permission.teams', false);
        // The particle surface needs laravel-beam's route macros (absent here) — Resources::register no-ops.
        $c->set('beam.rank.register_resources', false);

        // Booting LaravelDataServiceProvider alone would be a FALSE GREEN. The package ships
        // `name_mapping_strategy.input => null`, but the only host that runs this code
        // (`~/Herd/splicewire-app/config/data.php`) sets it to CamelCaseMapper. A DTO hydrates fine
        // under testbench defaults and silently stops mapping under the host's mapper, so the
        // harness mirrors the host, not the package default.
        $c->set('data.name_mapping_strategy.input', CamelCaseMapper::class);

        // Structure caching points at `app_path('Data')` by default, which does not exist under
        // testbench — and a cached reflection analysis across runs is exactly what a harness
        // should not carry.
        $c->set('data.structure_caching.enabled', false);
    }

    protected function createFixtureSchema(): void
    {
        Schema::create('users', function (Blueprint $t): void {
            $t->id();
            $t->string('name')->nullable();
            $t->string('email')->nullable();
            $t->timestamps();
        });

        Schema::create('songs', function (Blueprint $t): void {
            $t->id();
            $t->string('title')->nullable();
            $t->timestamps();
        });

        // spatie/laravel-activitylog storage — the substrate RankRecorder rides.
        Schema::create('activity_log', function (Blueprint $t): void {
            $t->bigIncrements('id');
            $t->string('log_name')->nullable()->index();
            $t->text('description');
            $t->nullableMorphs('subject', 'subject');
            $t->nullableMorphs('causer', 'causer');
            $t->string('event')->nullable();
            $t->json('attribute_changes')->nullable();
            $t->json('properties')->nullable();
            $t->uuid('batch_uuid')->nullable();
            $t->timestamps();
        });

        Schema::create(Beam::table('rank_trees'), function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('parent_id')->nullable()->index();
            $t->string('user_type')->nullable();
            $t->string('user_id')->nullable();
            $t->string('name');
            $t->string('visibility')->nullable()->index();
            $t->timestamps();
            $t->index(['user_type', 'user_id']);
        });

        Schema::create(Beam::table('ranks'), function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->string('user_type');
            $t->string('user_id');
            $t->string('type')->index();
            $t->string('rankable_type');
            $t->string('rankable_id');
            $t->uuid('tree_id')->nullable()->index();
            $t->unsignedInteger('position')->nullable();
            $t->double('value')->nullable();
            $t->timestamps();
            $t->unique(['user_type', 'user_id', 'type', 'rankable_type', 'rankable_id', 'tree_id'], 'ranks_unique');
        });

        // Mirrors the migration's untreed partial unique index (NULL tree_id rows escape
        // `ranks_unique` because NULLs compare distinct — the DB-level bare-dedup guard).
        DB::statement(
            'create unique index ranks_unique_untreed on '.Beam::table('ranks')
            .' (user_type, user_id, type, rankable_type, rankable_id) where tree_id is null'
        );
    }

    protected function createSpatieSchema(): void
    {
        Schema::create('permissions', function (Blueprint $t): void {
            $t->id();
            $t->string('name');
            $t->string('guard_name');
            $t->timestamps();
            $t->unique(['name', 'guard_name']);
        });
        Schema::create('roles', function (Blueprint $t): void {
            $t->id();
            $t->string('name');
            $t->string('guard_name');
            $t->timestamps();
            $t->unique(['name', 'guard_name']);
        });
        Schema::create('model_has_permissions', function (Blueprint $t): void {
            $t->unsignedBigInteger('permission_id');
            $t->string('model_type');
            $t->unsignedBigInteger('model_id');
            $t->index(['model_id', 'model_type']);
            $t->primary(['permission_id', 'model_id', 'model_type']);
        });
        Schema::create('model_has_roles', function (Blueprint $t): void {
            $t->unsignedBigInteger('role_id');
            $t->string('model_type');
            $t->unsignedBigInteger('model_id');
            $t->index(['model_id', 'model_type']);
            $t->primary(['role_id', 'model_id', 'model_type']);
        });
        Schema::create('role_has_permissions', function (Blueprint $t): void {
            $t->unsignedBigInteger('permission_id');
            $t->unsignedBigInteger('role_id');
            $t->primary(['permission_id', 'role_id']);
        });
    }
}
