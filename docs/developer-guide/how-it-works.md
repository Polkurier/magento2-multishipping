<!--
 ~ Copyright (c) 2026 Polkurier.pl
 ~ Licensed under the MIT License, see LICENSE.md
-->
# How it works

[Developer guide](README.md) › How it works

```
The shipping step       a Choose a pickup point button for each method that takes a point
        │
        │  Continue to Billing Information
        ▼
Saving the methods      each address's point checked with Polkurier and stored,
        │               or back to the shipping step with a message
        ▼
Cash on delivery        the billing step: cash on delivery off if any address can't collect it
        │
        │  Go to Review Your Order
        ▼
The review step         each address's stored point in its method title
        │
        │  Place Order
        ▼
The orders              the points required again, then each copied onto its address's order
```

Points are selected per quote address through the shipping module's public contract,
`Polkurier\Shipping\Api\PickupPointManagementInterface`, which takes the address's id on a
multi-address cart. The module uses nothing of the shipping module beyond its `Api` interfaces,
`Polkurier\Shipping\Model\Carrier\Polkurier::CODE` and the map's front-end contract.

## The shipping step

Under each address, every method that takes a point gets a **Choose a pickup point** button. It
opens the shipping module's map (`Polkurier_Shipping/js/model/points-map`), starting at the
address's postcode; the layout includes the `polkurier_points_map` handle, which puts the map's
settings on the page. Each method keeps the point chosen for it, and the selected method's point is
posted in the hidden input `pickup_point[<address id>]`. The form isn't submitted while a method
that requires a point has none. An address with no method that can take a point gets nothing.

The picker is [`Block\PickupPoint`](../../src/Block/PickupPoint.php) with `pickup-point.phtml` and
`pickup-point.js`. Its configuration is the address's id, its methods that deliver to a point and
whether each requires one (`PickupPointManagementInterface::getPointRequirement()`), the point
selected for it, and `searchQuery` (the postcode). While Polkurier can't be asked, the address
gets no picker. [`Plugin\ShippingStepPlugin`](../../src/Plugin/ShippingStepPlugin.php)
renders it in the slot Magento leaves under each address,
`Magento\Multishipping\Block\Checkout\Shipping::getItemsBoxTextAfter($address)`.

The shipping module's methods are headed **Delivery**: its carrier has no title, and the step would
print its code. The step prints method titles as escaped text, so the carrier logos are put in
front of each `shipping_method[...]` radio's label by a script,
[`Block\MethodLogos`](../../src/Block/MethodLogos.php) with `method-logos.js`; the logos come from
`Polkurier\Shipping\Api\CarrierLogoProviderInterface`.

## Saving the methods

When the shipping step is saved, for each address the post names:

```
the method posted for the address
├── to the door, or another carrier's ............................ selected point cleared
├── no point posted
│   ├── the point is required .................................... refused: no point
│   └── the point is optional .................................... selected point cleared
└── a point posted: selectPoint() ................................ checked with Polkurier
    ├── unknown, closed, or lacking a function the map ........... refused: not available
    │   requires
    ├── Polkurier can't be asked ................................. stored by its code alone
    └── found .................................................... stored with its name and
                                                                   address, and whether it
                                                                   takes cash on delivery
```

A refusal is a `Magento\Framework\Exception\InputException`, **Choose a pickup point for the
selected delivery method.** or **The chosen pickup point is not available. Choose another one.**,
and the controller shows the message on the shipping step. While Polkurier can't be asked
(`getPointRequirement()` throws), no method counts as requiring a point and a posted point is kept,
so checkout goes on. An address the post doesn't name keeps its method in Magento, so its point is
left alone too.

[`Plugin\CheckoutPlugin::beforeSetShippingMethods()`](../../src/Plugin/CheckoutPlugin.php) does this
for each address's posted method and point, when the form's controller
(`multishipping/checkout/shippingPost`) calls
`Magento\Multishipping\Model\Checkout\Type\Multishipping::setShippingMethods()`.

## Cash on delivery

The cash on delivery payment methods are turned off when any shipping address goes to a carrier or
point that can't collect it; the shipping module does that for every address of the cart, on
`payment_method_is_active`.

When an address's carrier collects but its pickup point doesn't, the billing step says why.
[`ViewModel\PointRefusedCod`](../../src/ViewModel/PointRefusedCod.php) decides, through
`PickupPointManagementInterface::isCodRefused()`, and
`point-refused-cod.phtml` prints the note in Magento's `payment_methods_after` container.

## The review step

The review step shows the shipping module's methods as the order will read: under **Delivery** when
the carrier has no title, with the point selected for the address added to the method title by
[`Model\PointDescriptionBuilder`](../../src/Model/PointDescriptionBuilder.php), which words the
orders too.
[`Plugin\OverviewPlugin::afterGetShippingAddressRate()`](../../src/Plugin/OverviewPlugin.php)
returns a changed copy of the rate; the rate itself is never changed.

## The orders

`Magento\Multishipping\Model\Checkout\Type\Multishipping::createOrders()` places one order per
address:

```
createOrders()
│
├── an address whose method requires a point has none selected .. the checkout stops with the
│                                                                 shipping step's message
▼
each address's order is built
│   checkout_type_multishipping_create_orders_single, in this order:
│   1. TagOrderObserver ........................ the quote address id on the order
│   2. DescribePickupPointObserver ............. the point in the order's shipping description
▼
the orders are saved, their e-mails sent
│
▼
checkout_submit_all_after
│   CopyPointsToOrdersObserver ................. each tagged order gets its address's point,
│                                                if the point's method is the order's
▼
ordinary Polkurier orders: the shipping module's admin ships them, and proposes the stored point
```

The check is [`Plugin\CheckoutPlugin::beforeCreateOrders()`](../../src/Plugin/CheckoutPlugin.php),
through `getPointRequirement()` and `getSelectedPoint()`. When Polkurier can't be asked, the orders
are let through rather than lost.

[`Observer\TagOrderObserver`](../../src/Observer/TagOrderObserver.php) records the quote address
id under `pickup_point_quote_address_id`
([`TagOrderObserver::FIELD_QUOTE_ADDRESS_ID`](../../src/Observer/TagOrderObserver.php)), since
Magento doesn't keep which address an order came from.
[`Observer\DescribePickupPointObserver`](../../src/Observer/DescribePickupPointObserver.php) names
the point before the order is saved and its e-mail sent; the point's name and address are left out
when they would overflow the 255-character `shipping_description` column.

[`Observer\CopyPointsToOrdersObserver`](../../src/Observer/CopyPointsToOrdersObserver.php) copies
the points through `Polkurier\Shipping\Api\OrderPointRepositoryInterface::copyFromQuote()`. A
failure is logged to Magento's log, never shown, and doesn't stop the other orders.

Next: [Extending the module](extending.md)
