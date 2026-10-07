<!--
 ~ Copyright (c) 2026 Polkurier.pl
 ~ All Rights Reserved
-->
# Package layout

[Developer guide](README.md) › Package layout

The Composer package is `polkurier/magento2-multishipping`; the Magento module is
`Polkurier_Multishipping`, namespace `Polkurier\Multishipping`. The module lives in `src/`. The
package root holds `composer.json`, which autoloads `src/registration.php` and maps the namespace
to `src/`, plus the README and these docs.

```
src/
    Block/
        MethodLogos.php            carrier logos for the method lists
        PickupPoint.php            the pickup point picker of one address
    Observer/
        TagOrderObserver.php       notes each order's quote address
        CopyPointsToOrdersObserver.php   copies the points onto the saved orders
    Plugin/
        ShippingStepPlugin.php     the shipping step's picker and heading
        CheckoutPlugin.php         stores and requires the points in the checkout model
        OverviewPlugin.php         the review step's heading and point
    Test/Unit/                     unit tests
    ViewModel/
        PointRefusedCod.php        whether the billing step notes that a point refuses cash on delivery
    etc/
        module.xml                 load order: after Magento_Multishipping and Polkurier_Shipping
        di.xml                     the observer's logger: the shipping module's channel
        frontend/di.xml            the three plugins
        frontend/events.xml        the observers
    i18n/pl_PL.csv                 Polish; English is built in
    view/frontend/
        layout/multishipping_checkout_shipping.xml, multishipping_checkout_billing.xml
        templates/pickup-point.phtml, method-logos.phtml, point-refused-cod.phtml
        web/js/pickup-point.js, method-logos.js
        web/css/pickup-point.css
```

Paths in the rest of this guide are relative to `src/`.

## Dependencies

The bridge depends on nothing but Magento itself, the shipping module and the Polkurier SDK: no
third-party Magento modules.

| Package | Why |
|---|---|
| `polkurier/magento2-shipping` | the carrier, pickup point storage (`OrderPointRepositoryInterface`, `QuotePointRepositoryInterface`), point validation (`PointSelectionRecorder`), the map configuration (`MapConfigProvider`) and its JS (`Polkurier_Shipping/js/model/points-map`), carrier logos, the point's wording on the order (`PointDescriptionBuilder`, `DescribePickupPointObserver`), the log channel |
| `polkurier/polkurier-sdk` | its exception, caught when the carrier list can't be read (`ViewModel\PointRefusedCod`) |
| `magento/module-multishipping` | the checkout being extended: its blocks, checkout model and events |
| `magento/module-quote`, `magento/module-sales` | quote addresses and orders |
| `magento/framework` | blocks, plugins, observers |

`etc/module.xml` loads the module after `Magento_Quote`, `Magento_Sales`, `Magento_Multishipping`
and `Polkurier_Shipping`, so its layout and plugins apply on top of theirs.

The module adds no configuration, database tables, ACL resources, admin screens, REST routes or
scheduled jobs. The shipping module's settings apply: which carriers deliver to points, the map,
the point functions a usable point must have, cash on delivery.

## Conventions

The module follows the shipping module's conventions: `declare(strict_types=1)` and the
copyright header in every file, lines within 120 characters where readability allows (wrapped as
in the shipping module), `readonly` services with promoted constructor dependencies, class
docblocks that say what the class is for and which event or method it hooks, translatable
user-facing strings with their Polish translation in `i18n/pl_PL.csv`.

Next: [How it works](how-it-works.md)
