<?php

use Splicewire\Beam\Rank\Tests\TestCase;

uses(TestCase::class)->in('.');

// NOTE: the Config Section test (tests/Config/BeamRankConfigSectionTest.php) is a CLASS-BASED test
// that explicitly extends its own ConfigTestCase (beam-core + data-schemas booted). Pest's
// uses()->in() binds closure-based tests only, so it leaves that class untouched — no binding here.
