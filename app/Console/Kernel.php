<?php

namespace App\Console;

use Mova\Console\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    /**
     * Register custom application commands here.
     */
    protected function commands(): array
    {
        return [
            // Commands\CustomCommand::class,
        ];
    }
}