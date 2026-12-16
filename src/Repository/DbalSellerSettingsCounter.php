<?php

declare(strict_types=1);

namespace Tmonier\SyliusFacturXPlugin\Repository;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Types;

final readonly class DbalSellerSettingsCounter implements SellerSettingsCounterInterface
{
    // shortcut: the default table name, a custom mapping of the settings resource would need the metadata, when someone overrides it.
    private const SQL = <<<'SQL'
        SELECT COUNT(*), COALESCE(SUM(CASE
            WHEN legal_name IS NULL OR legal_name = ''
              OR ((siren IS NULL OR siren = '') AND (siret IS NULL OR siret = '') AND (vat_number IS NULL OR vat_number = ''))
            THEN 1 ELSE 0 END), 0)
        FROM tmonier_facturx_channel_settings
        WHERE enabled = ?
        SQL;

    public function __construct(
        private Connection $connection,
    ) {
    }

    public function count(): SellerSettingsCount
    {
        $row = $this->connection->fetchNumeric(self::SQL, [true], [Types::BOOLEAN]);

        return false === $row ? new SellerSettingsCount(0, 0) : new SellerSettingsCount($this->integer($row[0]), $this->integer($row[1]));
    }

    /** The driver gives an int or a numeric string, according to the platform. */
    private function integer(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }
}
