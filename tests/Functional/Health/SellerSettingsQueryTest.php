<?php

declare(strict_types=1);

namespace Tests\Tmonier\SyliusFacturXPlugin\Functional\Health;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Tmonier\SyliusFacturXPlugin\Repository\SellerSettingsCount;
use Tmonier\SyliusFacturXPlugin\Repository\SellerSettingsCounterInterface;

/**
 * The aggregate query behind the probe, against the real schema: one read of a table with one row per channel.
 */
final class SellerSettingsQueryTest extends KernelTestCase
{
    use SellerSettingsTestTrait;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->emptyTheSettingsInATransaction();
    }

    protected function tearDown(): void
    {
        $this->rollBackTheSettings();
        parent::tearDown();
    }

    public function testNoSettingsCountsNothing(): void
    {
        self::assertEquals(new SellerSettingsCount(0, 0), $this->counts());
    }

    public function testADisabledChannelIsNotCountedEvenWithoutSellerData(): void
    {
        $this->settings(false);

        self::assertEquals(new SellerSettingsCount(0, 0), $this->counts());
    }

    public function testAnEnabledChannelWithALegalNameAndASirenIsComplete(): void
    {
        $this->settings(true, 'Sylius Test SAS', siren: '732829320');

        self::assertEquals(new SellerSettingsCount(1, 0), $this->counts());
    }

    public function testASiretAloneIsEnough(): void
    {
        $this->settings(true, 'Sylius Test SAS', siret: '73282932000017');

        self::assertEquals(new SellerSettingsCount(1, 0), $this->counts());
    }

    public function testAVatNumberAloneIsEnough(): void
    {
        $this->settings(true, 'Sylius Test SAS', vatNumber: 'FR44732829320');

        self::assertEquals(new SellerSettingsCount(1, 0), $this->counts());
    }

    public function testAnEnabledChannelWithoutALegalNameIsIncomplete(): void
    {
        $this->settings(true, null, siren: '732829320', siret: '73282932000017', vatNumber: 'FR44732829320');

        self::assertEquals(new SellerSettingsCount(1, 1), $this->counts());
    }

    public function testAnEnabledChannelWithoutAnyIdentifierIsIncomplete(): void
    {
        $this->settings(true, 'Sylius Test SAS');

        self::assertEquals(new SellerSettingsCount(1, 1), $this->counts());
    }

    public function testEmptyStringsCountAsMissing(): void
    {
        $this->settings(true, '', siren: '732829320');
        $this->settings(true, 'Sylius Test SAS', siren: '', siret: '', vatNumber: '');

        self::assertEquals(new SellerSettingsCount(2, 2), $this->counts());
    }

    public function testEveryChannelIsCountedOnItsOwn(): void
    {
        $this->settings(true, 'Sylius Test SAS', siren: '732829320');
        $this->settings(true, 'Sylius Test SAS');
        $this->settings(true);
        $this->settings(false);

        self::assertEquals(new SellerSettingsCount(3, 2), $this->counts());
    }

    private function counts(): SellerSettingsCount
    {
        $counter = self::getContainer()->get('tmonier_facturx.repository.seller_settings_counter');
        self::assertInstanceOf(SellerSettingsCounterInterface::class, $counter);

        return $counter->count();
    }
}
