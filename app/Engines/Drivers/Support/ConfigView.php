<?php

declare(strict_types=1);

namespace App\Engines\Drivers\Support;

use Illuminate\Contracts\View\Factory;
use LogicException;

final readonly class ConfigView
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function render(string $view, array $data): string
    {
        $views = resolve(Factory::class);

        throw_unless($views->exists($view), LogicException::class, "There is no config file view {$view}.");

        return $views->make($view, $data)->render();
    }
}
