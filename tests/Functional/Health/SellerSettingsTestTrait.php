<?php

declare(strict_types=1);

namespace Tests\Tmonier\SyliusFacturXPlugin\Functional\Health;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Sylius\Component\Core\Model\Channel;
use Tmonier\SyliusFacturXPlugin\Entity\ChannelSettings;

/**
 * Channels and Factur-X settings written through the ORM, in a transaction rolled back after each test. No identifier is
 * given: the ORM (sequence or auto increment) chooses it, so the same code runs on MySQL, MariaDB and PostgreSQL.
 * A channel takes the currency, locale and tax strategy of an existing one.
 */
trait SellerSettingsTestTrait
{
    private int $channelNumber = 0;

    private function connection(): Connection
    {
        $connection = self::getContainer()->get('database_connection');
        self::assertInstanceOf(Connection::class, $connection);

        return $connection;
    }

    private function emptyTheSettingsInATransaction(): void
    {
        $this->connection()->beginTransaction();
        $this->connection()->executeStatement('DELETE FROM tmonier_facturx_channel_settings');
    }

    private function rollBackTheSettings(): void
    {
        while ($this->connection()->isTransactionActive()) {
            $this->connection()->rollBack();
        }
    }

    /** Adds a channel with its own Factur-X settings; the seller data is NULL unless given. */
    private function settings(bool $enabled, ?string $legalName = null, ?string $siren = null, ?string $siret = null, ?string $vatNumber = null): void
    {
        $settings = new ChannelSettings();
        $settings->setChannel($this->newChannel());
        $settings->setEnabled($enabled);
        $settings->setLegalName($legalName);
        $settings->setSiren($siren);
        $settings->setSiret($siret);
        $settings->setVatNumber($vatNumber);
        $this->entityManager()->persist($settings);
        $this->entityManager()->flush();
    }

    private function newChannel(): Channel
    {
        $model = $this->entityManager()->getRepository(Channel::class)->findOneBy([], ['code' => 'ASC']);
        self::assertInstanceOf(Channel::class, $model);

        $code = 'HEALTH_' . ++$this->channelNumber;
        $channel = new Channel();
        $channel->setCode($code);
        $channel->setName($code);
        $channel->setBaseCurrency($model->getBaseCurrency());
        $channel->setDefaultLocale($model->getDefaultLocale());
        $channel->setTaxCalculationStrategy($model->getTaxCalculationStrategy());
        $this->entityManager()->persist($channel);

        return $channel;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = self::getContainer()->get('doctrine.orm.entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        return $entityManager;
    }
}
