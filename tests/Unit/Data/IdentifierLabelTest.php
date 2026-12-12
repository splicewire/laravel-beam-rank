<?php

use Schemastud\DataSchemas\Attributes\Title;
use Splicewire\Beam\Rank\Data\RankData;
use Splicewire\Beam\Rank\Data\RankTreeData;
use Splicewire\Beam\Rank\Data\RankTreeInputData;
use Splicewire\Beam\Rank\Data\RankTreeReorderData;
use Splicewire\Beam\Rank\Data\RankTreeReorderInputData;

it('declares a human-readable schema title for the rank DTO', function (string $class, string $label) {
    $titles = (new ReflectionClass($class))->getAttributes(Title::class);

    expect($titles)->toHaveCount(1);
    expect($titles[0]->newInstance()->value)->toBe($label);
})->with([
    'rank' => [RankData::class, 'Rank'],
    'rank tree' => [RankTreeData::class, 'Rank tree'],
    'rank tree input' => [RankTreeInputData::class, 'Rank tree input'],
    'reorder result' => [RankTreeReorderData::class, 'Rank tree reorder result'],
    'reorder input' => [RankTreeReorderInputData::class, 'Rank tree reorder input'],
]);
