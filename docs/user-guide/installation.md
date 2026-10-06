<!--
 ~ Copyright (c) 2026 Polkurier.pl
 ~ All Rights Reserved
-->
# Installation

[User guide](README.md) › Installation

## Requirements

- Magento Open Source or Adobe Commerce 2.4.7 or later, with its multi-address checkout module,
  `Magento_Multishipping`, enabled. If your store has removed or disabled it, you don't need this
  module; the regular checkout gets pickup points from the shipping module alone.
- The Polkurier shipping module, `polkurier/magento2-shipping`, installed and connected to your
  Polkurier account. Composer installs it along with this module if it isn't there yet.
- PHP 8.3, 8.4 or 8.5.

## Installing

Install with Composer from the Magento root directory:

```bash
composer require polkurier/magento2-multishipping
```

```bash
bin/magento module:enable Polkurier_Multishipping
```

```bash
bin/magento setup:upgrade
```

In production mode, also compile the code, deploy the static files and clear the cache:

```bash
bin/magento setup:di:compile
```

```bash
bin/magento setup:static-content:deploy pl_PL en_US
```

```bash
bin/magento cache:flush
```

The module comes with English and Polish translations. It adds no settings, database tables or
scheduled jobs of its own.

## Updating

```bash
composer update polkurier/magento2-multishipping
```

```bash
bin/magento setup:upgrade
```

In production, follow with the same compile, deploy and cache steps as above.

## Removing the module

```bash
bin/magento module:disable Polkurier_Multishipping
```

```bash
composer remove polkurier/magento2-multishipping
```

Customers can still check out with multiple addresses afterwards, but with no pickup point to
choose for an address. Carriers that deliver only to lockers or pickup points stay in the list, so
either switch them off or keep the module if you offer them. Orders already placed keep their
points: they're stored by the shipping module.

Next: [Checkout](checkout.md)
