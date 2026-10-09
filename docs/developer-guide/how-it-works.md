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

Points are stored per quote address, in the shipping module's `polkurier_quote_point` table, through
`Polkurier\Shipping\Api\QuotePointRepositoryInterface`. Its methods take a `quoteAddressId`; the
one-page checkout passes 0.

## The shipping step

Under each address, every method that takes a point gets a **Choose a pickup point** button. It
opens the shipping module's map (`Polkurier_Shipping/js/model/points-map`), starting at the
address's postcode. Each method keeps the point chosen for it, and the selected method's point is
posted in the hidden input `pickup_point[<address id>]`. The form isn't submitted while a method
that requires a point has none. An address with no method that can take a point gets nothing.

The picker is [`Block\PickupPoint`](../../src/Block/PickupPoint.php) with `pickup-point.phtml` and
`pickup-point.js`. Its configuration is the one-page checkout's, from the shipping module's
`Polkurier\Shipping\Model\PickupPoint\MapConfigProvider::getMapConfig()`, plus `addressId` and
`searchQuery` (the postcode). [`Plugin\ShippingStepPlugin`](../../src/Plugin/ShippingStepPlugin.php)
renders it in the slot Magento leaves under each address,
`Magento\Multishipping\Block\Checkout\Shipping::getItemsBoxTextAfter($address)`.

The shipping module's methods are headed **Delivery**: its carrier has no title, and the step would
print its code. The step prints method titles as escaped text, so the carrier logos are put in
front of each `shipping_method[...]` radio's label by a script,
[`Block\MethodLogos`](../../src/Block/MethodLogos.php) with `method-logos.js`.

## Saving the methods

When the shipping step is saved, for each address the post names:

```
the method posted for the address
├── not the shipping module's .................................... stored point deleted
└── the shipping module's
    ├── no point posted, or the method takes none
    │   ├── the point is required ................................ refused: no point
    │   └── the point is optional, or not taken .................. stored point deleted
    └── a point posted ........................................... looked up with Polkurier
        ├── unknown, closed, or lacking a function the map ....... refused: not available
        │   requires
        ├── Polkurier can't be asked ............................. stored, its id as its label
        └── found ................................................ stored with its label and
                                                                   whether it collects cash on
                                                                   delivery
```

A refusal is a `Magento\Framework\Exception\InputException`, **Choose a pickup point for the
selected delivery method.** or **The chosen pickup point is not available. Choose another one.**,
and the controller shows the message on the shipping step. While the carrier list can't be read,
no method counts as requiring a point. An address the post doesn't name keeps its method in
Magento, so its point is left alone too.

The check is the one-page checkout's, the shipping module's
`Polkurier\Shipping\Model\PickupPoint\PointSelectionRecorder::select()`.
[`Plugin\CheckoutPlugin::beforeSetShippingMethods()`](../../src/Plugin/CheckoutPlugin.php) passes it
each address's posted method and point, when the form's controller
(`multishipping/checkout/shippingPost`) calls
`Magento\Multishipping\Model\Checkout\Type\Multishipping::setShippingMethods()`.

## Cash on delivery

The cash on delivery payment methods are turned off when any shipping address goes to a carrier or
point that can't collect it. That's the shipping module's
`Polkurier\Shipping\Observer\Checkout\RestrictCashOnDeliveryObserver`, on
`payment_method_is_active`.

When an address's carrier collects but its pickup point doesn't, the billing step says why.
[`ViewModel\PointRefusedCod`](../../src/ViewModel/PointRefusedCod.php) decides, and
`point-refused-cod.phtml` prints the note in Magento's `payment_methods_after` container.

## The review step

The review step shows the shipping module's methods as the order will read: under **Delivery** when
the carrier has no title, with the address's stored point added to the method title, worded by the
shipping module's `Polkurier\Shipping\Model\PickupPoint\PointDescriptionBuilder`.
[`Plugin\OverviewPlugin::afterGetShippingAddressRate()`](../../src/Plugin/OverviewPlugin.php)
returns a changed copy of the rate; the rate itself is never changed.

## The orders

`Magento\Multishipping\Model\Checkout\Type\Multishipping::createOrders()` places one order per
address:

```
createOrders()
│
├── an address whose method requires a point has none stored .... the checkout stops with the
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
through `Polkurier\Shipping\Model\PickupPoint\PointSelectionRecorder::requirePoint()`. When the
carrier list can't be read, the orders are let through rather than lost.

[`Observer\TagOrderObserver`](../../src/Observer/TagOrderObserver.php) records the quote address
id under `pickup_point_quote_address_id`
([`TagOrderObserver::FIELD_QUOTE_ADDRESS_ID`](../../src/Observer/TagOrderObserver.php)), since
Magento doesn't keep which address an order came from. The shipping module's
`Polkurier\Shipping\Observer\Checkout\DescribePickupPointObserver` names the point before the order
is saved and its e-mail sent.

[`Observer\CopyPointsToOrdersObserver`](../../src/Observer/CopyPointsToOrdersObserver.php) copies
the points through `Polkurier\Shipping\Api\OrderPointRepositoryInterface::copyFromQuote()`. A
failure is logged to the shipping module's log (`var/log/polkurier/`), never shown, and doesn't
stop the other orders.

Next: [Extending the module](extending.md)
