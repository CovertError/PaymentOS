# PaymentOS

PaymentOS is a provider-agnostic Laravel payments package with a unified payment model, pluggable drivers, webhook normalization, and host-mounted HTTP routes.

## What ships in v1

- A package-first Laravel payments engine
- Published config and migrations
- A fluent facade and manager API
- Host-controlled route registration via `PaymentOS::routes()`
- Webhook logging, normalization, and idempotency
- A testing driver plus a Moyasar driver
- Orchestra Testbench coverage and a workbench app for manual QA

## Local development

```bash
composer install
composer workbench:build
composer test
```

To serve the workbench app:

```bash
composer serve
```
