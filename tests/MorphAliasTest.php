<?php

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Splicewire\Beam\Rank\Models\Rank;
use Splicewire\Beam\Rank\Models\RankTree;

/**
 * **This package aliases the models it owns, from its own provider.**
 *
 * The alias is the wire identifier a polymorphic row stores, and the permission-token prefix
 * (ADR-0118). An unaliased model leaks its FQCN into both. The package that owns the model owns
 * its alias, so a host should not have to declare one. splicewire-app's
 * `PolicyModelsAreAliasedTest` refuses any model with a bound policy that has no alias. Both rank
 * models get their policy bound from this package (`CascadePolicyRegistrar`), so both need one.
 */
it('registers a morph alias for each model it owns', function () {
    expect(Relation::getMorphedModel('rank'))->toBe(Rank::class)
        ->and(Relation::getMorphedModel('rank_tree'))->toBe(RankTree::class)
        ->and((new Rank)->getMorphClass())->toBe('rank')
        ->and((new RankTree)->getMorphClass())->toBe('rank_tree');
});

it('gives every model it binds a policy for an alias, so no FQCN leaks into a token', function () {
    $morphMap = Relation::morphMap();

    $policied = array_values(array_filter(
        array_keys(Gate::policies()),
        fn (string $model) => str_starts_with($model, 'Splicewire\\Beam\\Rank\\'),
    ));

    expect($policied)->not->toBeEmpty();

    $unaliased = array_values(array_filter($policied, fn (string $model) => array_search($model, $morphMap, true) === false));

    expect($unaliased)->toBe([], 'Policied without a morph alias: '.implode(', ', $unaliased));
});
