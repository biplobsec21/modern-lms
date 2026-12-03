<?php

use App\Providers\AppServiceProvider;
use App\Providers\FilesServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\HorizonServiceProvider;
use App\Providers\OtpServiceProvider;
use App\Providers\QueueServiceProvider;
use App\Providers\TenancyServiceProvider;

return [
    AppServiceProvider::class,
    FilesServiceProvider::class,
    FortifyServiceProvider::class,
    HorizonServiceProvider::class,
    OtpServiceProvider::class,
    QueueServiceProvider::class,
    TenancyServiceProvider::class,
];
