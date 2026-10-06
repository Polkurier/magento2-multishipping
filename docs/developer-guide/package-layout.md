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
    Model/
        PostedPoints.php           the points posted with the shipping methods, for the request
    Observer/
        CapturePostedPointsObserver.php   reads the posted points
        TagOrderObserver.php              notes each order's quote address
        CopyPointsToOrdersObserver.php    copies the points onto the saved orders
    Plugin/
        ShippingStepPlugin.php     the shipping step's picker and heading
        CheckoutPlugin.php         stores and requires the points in the checkout model
        OverviewPlugin.php         the review step's heading and point
    Test/Unit/                     unit tests
    etc/
        module.xml                 load order: after Magento_Multishipping and Polkurier_Shipping
        di.xml                     the observer's logger: the shipping module's channel
        frontend/di.xml            the three plugins
        frontend/events.xml        the observers
    i18n/pl_PL.csv                 Polish; English is built in
    view/frontend/
        layout/multishipping_checkout_shipping.xml
        templates/pickup-point.phtml, method-logos.phtml
        web/js/pickup-point.js, method-logos.js
        web/css/pickup-point.css
```

Paths in the rest of this guide are relative to `src/`.

## Dependencies

| Package | Why |
|---|---|
| `polkurier/magento2-shipping` | the carrier, pickup point storage (`OrderPointStore`), point validation (`PointSelection`), the map configuration (`MapConfigProvider`) and its JS (`Polkurier_Shipping/js/model/points-map`), carrier logos, the point's wording on the order (`PointDescription`, `DescribePickupPointObserver`), the log channel |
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
copyright header in every file, `readonly` services with promoted constructor dependencies,
class docblocks that say what the class is for and which event or method it hooks, translatable
user-facing strings with their Polish translation in `i18n/pl_PL.csv`.

Next: [How it works](how-it-works.md)
