<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Executor\Enums;

use Pharaonic\SmartEnum\SmartEnum;

enum ExecutorType: int
{
    use SmartEnum;

    case ALWAYS = 1;
    case ONCE = 2;

    /**
     * The 12.0 name of ALWAYS, kept so executors written for 12.0.x keep working.
     *
     * @deprecated Use ExecutorType::ALWAYS.
     */
    public const Always = self::ALWAYS;

    /**
     * The 12.0 name of ONCE, kept so executors written for 12.0.x keep working.
     *
     * @deprecated Use ExecutorType::ONCE.
     */
    public const Once = self::ONCE;

    /**
     * Check if the executor will be executed always.
     */
    public function isAlways(): bool
    {
        return $this === self::ALWAYS;
    }

    /**
     * Check if the executor will be executed once.
     */
    public function isOnce(): bool
    {
        return $this === self::ONCE;
    }

    /**
     * Human-readable label of the type.
     */
    public function label(): string
    {
        return match ($this) {
            self::ALWAYS => 'Always',
            self::ONCE => 'Once',
        };
    }
}
