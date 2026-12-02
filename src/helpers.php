<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Pharaonic\Laravel\Executor\ExecutorManager;

if (! function_exists('executor')) {
    /**
     * The executor manager: the instance behind the Executor facade and
     * dependency injection of ExecutorManager.
     */
    function executor(): ExecutorManager
    {
        $manager = Container::getInstance()->make(ExecutorManager::class);

        if (! $manager instanceof ExecutorManager) {
            throw new LogicException('The executor manager binding must be an '.ExecutorManager::class.'.');
        }

        return $manager;
    }
}
