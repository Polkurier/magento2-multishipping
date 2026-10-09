<!--
 ~ Copyright (c) 2026 Polkurier.pl
 ~ Licensed under the MIT License, see LICENSE.md
-->
# Package layout

[Developer guide](README.md) › Package layout

The Composer package is `polkurier/magento2-multishipping`; the Magento module is
`Polkurier_Multishipping`, namespace `Polkurier\Multishipping`. The module lives in `src/`. The
package root holds `composer.json`, which autoloads `src/registration.php` and maps the namespace
to `src/`, plus the README and these docs.

```
src/
    Block/              the pickup point picker and the carrier logos of the shipping step
    Observer/           putting each address's point onto its order
    Plugin/             plugins on Magento's multi-address checkout blocks and checkout model
    ViewModel/          the billing step's note that a point refuses cash on delivery
    Test/Unit/          unit tests
    etc/                the module's load order, and its plugins and observers (frontend area)
    i18n/               en_US.csv lists every phrase; pl_PL.csv holds the Polish translation
    view/frontend/      the shipping and billing steps' layouts, templates, JS and CSS
```

Paths in the rest of this guide are relative to `src/`.

The module adds no configuration, database tables, ACL resources, admin screens, REST routes or
scheduled jobs. The shipping module's settings apply: which carriers deliver to points, the map,
the point functions a usable point must have, cash on delivery.

## Dependencies

Required:

| Package | Why |
|---|---|
| `polkurier/magento2-shipping` | the carrier, pickup point storage and validation, the map and its configuration, carrier logos, the point's wording on the order, the log channel |
| `polkurier/polkurier-sdk` | its exception, caught when the carrier list can't be read ([`ViewModel\PointRefusedCod`](../../src/ViewModel/PointRefusedCod.php)) |
| `magento/module-multishipping` | the checkout being extended: its blocks, checkout model and events |
| `magento/module-quote`, `magento/module-sales` | quote addresses and orders |
| `magento/module-ui` | the alert when no pickup point was chosen |
| `magento/framework` | blocks, plugins, observers |

`etc/module.xml` loads the module after `Magento_Quote`, `Magento_Sales`, `Magento_Multishipping`
and `Polkurier_Shipping`, so its layout and plugins apply on top of theirs.

Next: [How it works](how-it-works.md)
