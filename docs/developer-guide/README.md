<!--
 ~ Copyright (c) 2026 Polkurier.pl
 ~ Licensed under the MIT License, see LICENSE.md
-->
# Polkurier for Magento's multi-address checkout: developer guide

`Polkurier_Multishipping` builds on the Polkurier shipping module, `polkurier/magento2-shipping`
(`Polkurier_Shipping`), whose developer guide describes the carrier, pickup point storage, the map
and its configuration.

See also the [user guide](../user-guide/README.md).

## Chapters

1. [Installation](installation.md): requirements, installing, updating and removing the module
2. [Package layout](package-layout.md): where things are, and what the module depends on
3. [How it works](how-it-works.md): the shipping step, saving the methods, the review step and
   the orders
4. [Extending the module](extending.md): templates, styles and events
5. [Tests](tests.md)

## What lives where

This module holds everything specific to Magento's multi-address checkout (`Magento_Multishipping`).
The storage of points, the map, the validation of a point with Polkurier and the wording on the
order are in the shipping module.

## Principles worth knowing up front

- **Nothing here talks to Polkurier directly.** Every lookup goes through the shipping module's
  services, which degrade gracefully when Polkurier can't be reached.
- **Orders are never lost over a point.** Once the orders are placed, a point that can't be
  copied to its order is logged, and the other orders go through.
