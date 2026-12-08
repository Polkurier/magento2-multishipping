<!--
 ~ Copyright (c) 2026 Polkurier.pl
 ~ Licensed under the MIT License, see LICENSE.md
-->
# Tests

[Developer guide](README.md) › Tests

Unit tests are in `src/Test/Unit`, mirroring the source tree. Run them with Magento's unit test
configuration from the Magento root:

```bash
vendor/bin/phpunit -c dev/tests/unit/phpunit.xml.dist vendor/polkurier/magento2-multishipping/src/Test/Unit
```

A warning about Magento's Allure reporting extension missing its config file comes from Magento's
test configuration and doesn't affect the results.

## What's covered

Each plugin and observer has its test, for example
[`Plugin/CheckoutPluginTest`](../../src/Test/Unit/Plugin/CheckoutPluginTest.php) (each address's
posted point is selected or cleared, `createOrders()` requires a point where one is needed, and
checkout goes on while Polkurier can't be asked) and
[`Observer/CopyPointsToOrdersObserverTest`](../../src/Test/Unit/Observer/CopyPointsToOrdersObserverTest.php)
(a failing copy is logged without stopping the rest). The tests build the Magento objects with
stubs, so they need no database and no connection to Polkurier.
