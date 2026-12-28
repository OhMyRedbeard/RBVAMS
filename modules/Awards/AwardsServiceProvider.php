<?php

namespace Modules\Awards;

use App\Modules\AbstractModuleServiceProvider;

class AwardsServiceProvider extends AbstractModuleServiceProvider
{
    protected function slug(): string
    {
        return 'awards';
    }
}
