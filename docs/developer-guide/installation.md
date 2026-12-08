<!--
 ~ Copyright (c) 2026 Polkurier.pl
 ~ Licensed under the MIT License, see LICENSE.md
-->
# Installation

[Developer guide](README.md) › Installation

## Requirements

- Magento Open Source or Adobe Commerce 2.4.7 or later, with `Magento_Multishipping` enabled.
- The Polkurier shipping module, `polkurier/magento2-shipping`, installed and connected to a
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

## When the picker doesn't show

When a method that delivers to a point has no **Choose a pickup point** button in the
multi-address checkout, but has one in the regular checkout, check:

- that the module is enabled, and that the static files were deployed after installing it:

  ```bash
  bin/magento module:status Polkurier_Multishipping
  ```

- that the theme's multi-address shipping template keeps the slot the picker is rendered in (see
  [Your own multi-address shipping template](extending.md#your-own-multi-address-shipping-template)).

When the shipping step is submitted without a required point, the browser normally stops it. If the
customer is sent back with **Choose a pickup point for the selected delivery method.** instead, a
script on the page is failing; the browser console shows which.

A point that couldn't be copied to its order is logged to Magento's `var/log/exception.log`, with
the order number and the reason.

## Updating

Update it together with the shipping module, whose public contract it builds on:

```bash
composer update polkurier/magento2-shipping polkurier/magento2-multishipping
```

```bash
bin/magento setup:upgrade
```

In production mode, follow with the same compile, deploy and cache steps as above.

## Removing the module

```bash
bin/magento module:disable Polkurier_Multishipping
```

```bash
composer remove polkurier/magento2-multishipping
```

The user guide says
[what changes for the store afterwards](../user-guide/troubleshooting.md#removing-the-add-on).

Next: [Package layout](package-layout.md)
