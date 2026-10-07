<!--
 ~ Copyright (c) 2026 Polkurier.pl
 ~ All Rights Reserved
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

- `Plugin/CheckoutPluginTest`: the points posted for each address reach `PointSelectionRecorder::select()`
  with the right method and address, an address the post leaves out is left alone, and
  `createOrders()` requires a point for every address with one of the shipping module's methods.
- `Plugin/OverviewPluginTest`: the review step's rate gets the neutral heading and the stored
  point, on a copy, and other carriers' rates are returned untouched.
- `Plugin/ShippingStepPluginTest`: the picker follows each address's methods, the slot is left
  as it was without it, and Polkurier methods get the neutral heading.
- `Observer/CopyPointsToOrdersObserverTest`: each tagged order gets its address's point, an order
  whose method isn't the point's doesn't, and a failing copy is logged without stopping the rest.
- `Observer/TagOrderObserverTest`: each order remembers the quote address it was made for.

The tests build the Magento objects with stubs, so they need no database and no connection to
Polkurier.
