# Changelog

## Unreleased

## 1.3.0 (2026-12-17)

### Added

- Health probe `facturx.seller_settings` for the [platform health plugin](https://github.com/thibmonier/sylius-platform-health-plugin): `warning` when the global switch `enabled` is `false` while a channel is enabled, `critical` when an enabled channel has no legal name or none of SIREN, SIRET and VAT number (its invoices fall back to a plain PDF; critical wins when both apply). The health plugin is only suggested (`suggest`), never required: the probe is loaded only when it is installed. Read-only aggregate query, counts only in the summary, no migration.

## 1.2.2 (2026-12-11)

### Changed

- Internal modernisation with Rector: the due date (BT-9) is computed with `DateInterval` instead of `modify()`
  (same date), `instanceof` checks replace `null` comparisons. No behaviour change.
- Development only: PHPUnit 11.5 and 12.5 are allowed besides 10.5; the CI runs Symfony 7.4 instead of 6.4 and runs
  the non-unit suite even when the unit suite fails.

## 1.2.1 (2026-11-13)

### Fixed

- `FrenchIdentifiers::isValidSiret()` accepted a SIRET of La Poste (SIREN `356000000`) only when
  the sum of its digits is a multiple of 5. The head office SIRET, `35600000000048`, follows the
  Luhn key instead and was refused. A SIRET of La Poste is now valid when it passes either rule.

## 1.2.0 (2026-11-01)

### Added

- BT-128 links to digital product passports in the invoice lines: `PassportUrlResolverInterface`
  port, `InvoiceLine::documentReference`, `AdditionalReferencedDocument` (TypeCode 916) in the
  CII XML, enabled by the `dpp_link_in_invoice` option (default `false`).

### Security

- `downloadXmlAction` now checks `InvoiceVoter::ACCESS` (from `sylius/invoicing-plugin`) before
  serving the Factur-X XML, mirroring the access control applied to the PDF download of the core
  plugin (`DownloadInvoiceAction`). Applications that restrict invoice access via a custom voter
  now have the XML download protected as well.

## 1.1.0 (2026-10-12)

### Added

- `InvoicePaymentTermsProviderInterface`: per-invoice due date (BT-9) and payment terms
  (BT-20), e.g. for orders paid on account. Services implementing it are autoconfigured with
  the `tmonier_facturx.invoice_payment_terms_provider` tag (priority: highest first); the first
  provider returning terms wins.
- `ChannelSettingsPaymentTermsProvider`: the 1.0 behaviour (issue date + payment due days when
  an amount is due, channel payment terms text), used when no provider handles an invoice.
- `CompositeInvoicePaymentTermsProvider` (`tmonier_facturx.payment_terms_provider`, alias
  `InvoicePaymentTermsProviderInterface`). When an amount is due, provider terms with neither
  due date nor text are skipped (BR-CO-25); when nothing is due (paid invoice), the due date
  is dropped. A provider passed to `FacturXInvoiceMapper` directly is wrapped in the composite,
  so the same rules apply.

### Changed

- `FacturXInvoiceMapper` takes an optional `InvoicePaymentTermsProviderInterface` constructor
  argument (the service is wired with the composite provider). Without it, the mapper behaves
  as in 1.0.

No change in the generated XML without a provider.

## 1.0.0 (2026-10-11)

First release.
