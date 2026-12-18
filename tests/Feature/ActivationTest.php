<?php

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Sineld\EagerJoin\Concerns\EagerLoadsWithJoins;
use Sineld\EagerJoin\EagerJoinServiceProvider;
use Sineld\EagerJoin\JoinEagerBuilder;

class ActivationPlainModel extends Model {}

class ActivationTraitModel extends Model
{
    use EagerLoadsWithJoins;
}

class ActivationOptedOutModel extends Model
{
    use EagerLoadsWithJoins;

    protected bool $eagerJoin = false;
}

function bootProvider(array $config): void
{
    EagerJoinServiceProvider::useGlobally(Builder::class);
    config()->set($config);
    (new EagerJoinServiceProvider(app()))->boot();
}

it('keeps the stock builder when disabled', function () {
    bootProvider(['eager-join.enabled' => false, 'eager-join.mode' => 'global']);

    expect(ActivationPlainModel::query())->not->toBeInstanceOf(JoinEagerBuilder::class)
        ->toBeInstanceOf(Builder::class);
});

it('swaps every model to the join builder in global mode', function () {
    bootProvider(['eager-join.enabled' => true, 'eager-join.mode' => 'global']);

    expect(ActivationPlainModel::query())->toBeInstanceOf(JoinEagerBuilder::class)
        ->and(ActivationPlainModel::query()->shouldJoinEagerLoads())->toBeTrue();
});

it('only uses the join builder for trait models in opt-in mode', function () {
    bootProvider(['eager-join.enabled' => true, 'eager-join.mode' => 'opt-in']);

    expect(ActivationPlainModel::query())->not->toBeInstanceOf(JoinEagerBuilder::class)
        ->and(ActivationTraitModel::query())->toBeInstanceOf(JoinEagerBuilder::class);
});

it('respects except_models, the model flag and per-query overrides', function () {

    expect(ActivationTraitModel::query()->shouldJoinEagerLoads())->toBeTrue()
        ->and(ActivationTraitModel::query()->withoutJoins()->shouldJoinEagerLoads())->toBeFalse()
        ->and(ActivationOptedOutModel::query()->shouldJoinEagerLoads())->toBeFalse()
        ->and(ActivationOptedOutModel::query()->joinEager()->shouldJoinEagerLoads())->toBeTrue();

    config()->set('eager-join.except_models', [ActivationTraitModel::class]);
    expect(ActivationTraitModel::query()->shouldJoinEagerLoads())->toBeFalse();

    config()->set('eager-join.enabled', false);
    expect(ActivationTraitModel::query()->joinEager()->shouldJoinEagerLoads())->toBeTrue();
});
