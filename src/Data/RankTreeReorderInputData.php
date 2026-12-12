<?php

namespace Splicewire\Beam\Rank\Data;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Splicewire\Beam\Data\BeamData;

/**
 * The caller's ordered rank-id list — index ⇒ position, which is the whole reorder payload.
 *
 * Declared as a DTO rather than left to `$request->input('ids')` because the op's INPUT is its
 * contract: `Ranks::reorder()` treats position as the list index, so the ORDER of this array is
 * the semantics and a client that cannot see the field from the published schema cannot send it.
 * The output twin is {@see RankTreeReorderData}.
 *
 * An empty list is legal and is a no-op reorder — refusing it would make "clear then re-apply"
 * an error the caller cannot avoid.
 *
 * @property list<string> $ids
 */
#[Title('Rank tree reorder input')]
#[TypeScript]
class RankTreeReorderInputData extends BeamData
{
    /**
     * @param  list<string>  $ids
     */
    public function __construct(
        #[Description('The ids of this tree\'s ranks, in their new order. Each rank takes its index in the list as its position, so the first id is position 0. Ids that are not in this tree are ignored, ranks left out keep their current position, and an empty list changes nothing.')]
        public array $ids = [],
    ) {}
}
