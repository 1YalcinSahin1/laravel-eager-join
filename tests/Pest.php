<?php

use Sineld\EagerJoin\Tests\TestCase;

uses(TestCase::class)->in('Feature');

dataset('connections', fn () => TestCase::connections());
