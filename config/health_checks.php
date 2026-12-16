<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Tmonier\SyliusFacturXPlugin\Health\SellerSettingsCheck;
use Tmonier\SyliusFacturXPlugin\Repository\DbalSellerSettingsCounter;

/*
 * The probe of the plugin, apart from its other services: the extension loads this file only when the health plugin
 * is installed. The autoconfiguration of the health plugin gives it its tag, never tag it by hand.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set('tmonier_facturx.repository.seller_settings_counter', DbalSellerSettingsCounter::class)->args([service('database_connection')]);
    $services
        ->set('tmonier_facturx.health.seller_settings', SellerSettingsCheck::class)
        ->args([service('tmonier_facturx.repository.seller_settings_counter'), param('tmonier_facturx.enabled')])
        ->autoconfigure()
    ;
};
