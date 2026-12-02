<?php

declare(strict_types=1);
use App\Modules\Accounting\Providers\AccountingServiceProvider;
use App\Modules\Auth\Providers\AuthModuleServiceProvider;
use App\Modules\Brand\Providers\BrandServiceProvider;
use App\Modules\User\Providers\UserServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,

    // KC modules. Each provider wires its own bindings, policies, and routes.
    AuthModuleServiceProvider::class,
    BrandServiceProvider::class,
    UserServiceProvider::class,
    AccountingServiceProvider::class,
    // App\Modules\Creator\Providers\CreatorServiceProvider::class,
    // App\Modules\Admin\Providers\AdminServiceProvider::class,
    // App\Modules\Academy\Providers\AcademyServiceProvider::class,
    // App\Modules\Partner\Providers\PartnerServiceProvider::class,
    // App\Modules\Notification\Providers\NotificationServiceProvider::class,
];
