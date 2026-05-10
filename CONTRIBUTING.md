# Contributing

This package is in private beta. Changes should stay small, reviewed, and aligned with the public WhatsApp Gateway API contract.

## Local Setup

```bash
composer install
vendor/bin/phpunit
```

Tests must not call the live API. Use placeholders and no-network test doubles.

## Safety Rules

- Do not add live API keys to tests, examples, docs, or commits.
- Do not commit webhook signing secrets or customer data.
- Keep examples using placeholders such as `wg_live_replace_with_your_key`, `+9665XXXXXXX`, and `replace_with_webhook_signing_secret`.
- Do not mention or depend on non-public implementation details.
- Keep the SDK limited to the public WhatsApp Gateway API and customer webhook contract.
