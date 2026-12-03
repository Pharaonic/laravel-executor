<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Executor\Tests\Fixtures;

use Pharaonic\Laravel\Executor\Models\Executor;

class CustomExecutorModel extends Executor
{
    /**
     * The records it saved, to prove the package used this model.
     *
     * @var array<int, string>
     */
    public static array $saved = [];

    protected static function booted(): void
    {
        parent::booted();

        static::saved(function (self $model): void {
            static::$saved[] = $model->name;
        });
    }
}
