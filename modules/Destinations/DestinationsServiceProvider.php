<?php

namespace Modules\Destinations;

use App\Modules\AbstractModuleServiceProvider;

class DestinationsServiceProvider extends AbstractModuleServiceProvider
{
    protected function slug(): string
    {
        return 'destinations';
    }
}
