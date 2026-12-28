<?php

namespace Modules\Events;

use App\Modules\AbstractModuleServiceProvider;

class EventsServiceProvider extends AbstractModuleServiceProvider
{
    protected function slug(): string
    {
        return 'events';
    }
}
