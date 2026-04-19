<?php

$providers = [
    App\Providers\AppServiceProvider::class,
    App\Providers\AuthServiceProvider::class,
];
if (class_exists(\Filament\PanelProvider::class)) {
    $providers[] = App\Providers\Filament\AdminPanelProvider::class;
}
return $providers;
