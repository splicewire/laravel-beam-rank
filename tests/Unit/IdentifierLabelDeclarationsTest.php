<?php

use Schemastud\DataSchemas\Attributes\Title;

it('declares titles for the Rank DTOs reached by the host identifier ratchet', function (string $class) {
    expect((new ReflectionClass($class))->getAttributes(Title::class))->not->toBeEmpty();
})->with([
    'Splicewire\\Beam\\Rank\\Data\\RankData',
    'Splicewire\\Beam\\Rank\\Data\\RankTreeData',
    'Splicewire\\Beam\\Rank\\Data\\RankTreeInputData',
    'Splicewire\\Beam\\Rank\\Data\\RankTreeReorderData',
    'Splicewire\\Beam\\Rank\\Data\\RankTreeReorderInputData',
]);
