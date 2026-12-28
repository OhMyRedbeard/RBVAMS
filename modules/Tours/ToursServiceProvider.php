<?php

namespace Modules\Tours;

use App\Modules\AbstractModuleServiceProvider;

class ToursServiceProvider extends AbstractModuleServiceProvider
{
    protected function slug(): string
    {
        return 'tours';
    }
}
