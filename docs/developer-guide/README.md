<!--
 ~ Copyright (c) 2026 Polkurier.pl
 ~ All Rights Reserved
-->
# Polkurier for Magento's multi-address checkout: developer guide

This guide explains how the `Polkurier_Multishipping` module is built and where you can hook into
it. It assumes you know Magento 2 module development, and the Polkurier shipping module,
`polkurier/magento2-shipping` (`Polkurier_Shipping`), whose developer guide describes everything
this module builds on: the carrier, pickup point storage, the map and its configuration.

For installation and everyday use, see the [user guide](../user-guide/README.md).

## Chapters

1. [Package layout](package-layout.md): where things are, and what the module depends on
2. [How it works](how-it-works.md): the shipping step, saving the methods, the review step and
   the orders
3. [Extending the module](extending.md): templates, styles and events
4. [Tests](tests.md)

## Why a separate module

Magento's multi-address checkout (`Magento_Multishipping`) is often disabled or removed, and it's
built differently from the one-page checkout: block templates and form posts instead of knockout
components and REST calls. Supporting it from the shipping module would make every store depend on
`Magento_Multishipping`, so the shipping module only *suggests* this bridge and never refers to
`Magento\Multishipping`. The bridge requires both and holds everything specific to that checkout;
the storage of points, the map, the validation of a point with Polkurier and the wording on the
order are the shipping module's and are reused as they are.

## Principles worth knowing up front

- **The storefront never shows the Polkurier name.** The multi-address checkout would print the
  carrier's title, or its code, as a heading; the module replaces it with a neutral one. Keep it
  that way in anything you add, including page source strings.
- **Nothing here talks to Polkurier directly.** Every lookup goes through the shipping module's
  services, which degrade gracefully when Polkurier can't be reached.
- **Orders are never lost over a point.** Once the orders are placed, a point that can't be
  copied to its order is logged, and the other orders go through.
