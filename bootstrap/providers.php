<?php

use App\Providers\AppServiceProvider;
use App\Providers\FilesServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\OtpServiceProvider;
use App\Providers\TenancyServiceProvider;

return [
    AppServiceProvider::class,
    FilesServiceProvider::class,
    FortifyServiceProvider::class,
    OtpServiceProvider::class,
    TenancyServiceProvider::class,
];
