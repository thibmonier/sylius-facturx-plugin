<?php

declare(strict_types=1);

namespace Tests\Tmonier\SyliusFacturXPlugin\Unit\DependencyInjection;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Tmonier\SyliusFacturXPlugin\DependencyInjection\TmonierSyliusFacturXExtension;
use Tmonier\SyliusFacturXPlugin\TmonierSyliusFacturXPlugin;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCheckInterface;

/**
 * A shop that installed the plugin and not the health plugin: the extension loads, no probe is registered, and no class of
 * the health plugin is needed. The interface check is injected, the health plugin being installed here for the tests.
 */
final class WithoutHealthPluginTest extends TestCase
{
    private const PROBE = 'tmonier_facturx.health.seller_settings';

    public function testTheExtensionLoadsWithoutAnyProbe(): void
    {
        $container = $this->loaded(static fn (string $interface): bool => false);

        self::assertTrue($container->hasDefinition('tmonier_facturx.xml.writer'), 'The services of the plugin are loaded.');
        self::assertFalse($container->hasDefinition(self::PROBE));
    }

    public function testNoServiceOfTheHealthNamespaceIsRegisteredWithoutTheHealthPlugin(): void
    {
        $container = $this->loaded(static fn (string $interface): bool => false);

        $classes = array_map(static fn (Definition $definition): ?string => $definition->getClass(), $container->getDefinitions());
        self::assertSame([], array_values(array_filter($classes, static fn (?string $class): bool => null !== $class && str_contains($class, '\\Health\\'))));
    }

    public function testTheProbeIsAutoconfiguredWhenTheHealthPluginIsInstalled(): void
    {
        $container = $this->loaded(static fn (string $interface): bool => HealthCheckInterface::class === $interface);

        self::assertTrue($container->hasDefinition(self::PROBE));
        self::assertTrue($container->getDefinition(self::PROBE)->isAutoconfigured());
    }

    public function testTheBundleHandsTheCheckToItsExtension(): void
    {
        $asked = [];
        $bundle = new TmonierSyliusFacturXPlugin(static function (string $interface) use (&$asked): bool {
            $asked[] = $interface;

            return false;
        });
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles', []);
        $container->setParameter('kernel.debug', false);
        $extension = $bundle->getContainerExtension();
        $container->registerExtension($extension);
        $extension->load([], $container);

        self::assertSame([HealthCheckInterface::class], $asked);
    }

    /**
     * @param \Closure(string): bool $interfaceExists
     */
    private function loaded(\Closure $interfaceExists): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles', []);
        $container->setParameter('kernel.debug', false);
        (new TmonierSyliusFacturXExtension($interfaceExists))->load([], $container);

        return $container;
    }
}
