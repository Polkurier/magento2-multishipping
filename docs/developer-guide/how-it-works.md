<!--
 ~ Copyright (c) 2026 Polkurier.pl
 ~ All Rights Reserved
-->
# How it works

[Developer guide](README.md) › How it works

The multi-address checkout goes shipping step → billing → review → orders. The module touches the
shipping step, the saving of its form, the review step and the moment the orders are created.
Points are stored per quote address in the shipping module's `polkurier_quote_point` table through
`Polkurier\Shipping\Api\QuotePointRepositoryInterface`, whose methods take a `quoteAddressId` for
exactly this purpose (the one-page checkout passes 0).

## The shipping step

`Magento\Multishipping\Block\Checkout\Shipping` renders every address with its methods from
`checkout/shipping.phtml` and leaves a slot under each address, `getItemsBoxTextAfter($address)`,
which returns an empty string. `Plugin\ShippingStepPlugin::afterGetItemsBoxTextAfter()` appends
the picker there: the child block `pickup_point` (`Block\PickupPoint`, declared in
`view/frontend/layout/multishipping_checkout_shipping.xml`), given the address and rendered with
`pickup-point.phtml`.

`Block\PickupPoint::getWidgetConfig()` asks the shipping module's
`Model\PickupPoint\MapConfigProvider::getMapConfig()` for the same configuration the one-page checkout
puts under `window.checkoutConfig.pickupPoints` (the methods that take a point with their point
providers and whether a point is required, the map token and its URL, the map's start position
and options, the point already stored for the address as `selected`), and adds:

| Key | Value |
|---|---|
| `addressId` | the quote address id |
| `searchQuery` | the address's postcode, where the map starts |

It returns `null` when no method of the address can take a point, and the template then prints
nothing. The template prints a hidden `<div class="pickup-point">` with a `data-mage-init` for
`Polkurier_Multishipping/js/pickup-point`, a hidden input `pickup_point[<address id>]` and a
`<template data-role="choice">` holding one picker: the point's label and the **Choose a pickup
point** button.

`view/frontend/web/js/pickup-point.js` finds the address's method radios,
`shipping_method[<address id>]`, and for each whose value names a method that takes a point
(`<carrierCode>_<method code>`, a key of `config.methods`) puts a copy of the picker right after
the radio's label and marks the methods' `.fieldset` with `has-pickup-points`, which
`pickup-point.css` lays out as a grid: radio, name, point. The button checks the radio and opens the
map with `Polkurier_Shipping/js/model/points-map`, passing the method's providers and the
postcode; the chosen point is kept per method in the page, and the hidden input always holds the
selected method's point id, or nothing. The form's `submit` is refused with
`Magento_Ui/js/modal/alert` when the selected method is marked `required` and no point is set.

The step heads each carrier's methods with `getCarrierName($carrierCode)`: the carrier's
configured title, or its code when there is none. The shipping module's carrier has no title (so
the one-page checkout shows none), which would print "polkurier" here;
`ShippingStepPlugin::afterGetCarrierName()` answers **Delivery** for it.

The step prints method titles as escaped text, so the logos the one-page checkout shows through
the `method_logo` extension attribute have no place to go. `Block\MethodLogos` (in the page's
`content` container) hands a map of method code → logo URL to
`view/frontend/web/js/method-logos.js`, which prepends an `<img class="shipping-method-logo">` to
the label of each `shipping_method[...]` radio whose value is in the map. The URLs come from the
shipping module's `Model\Carrier\CarrierLogoStorage` for the active carriers.

## Saving the methods

The form posts to `multishipping/checkout/shippingPost`, with `shipping_method[<address id>]` and
`pickup_point[<address id>]`; the controller calls `Multishipping::setShippingMethods()`, the only
place Magento sets them from.

`Plugin\CheckoutPlugin::beforeSetShippingMethods()` reads the posted `pickup_point` and goes through
the quote's shipping addresses. For each address the post names a method for, it calls the
shipping module's `Model\PickupPoint\PointSelectionRecorder::select()` with the method and the
posted point. That service deletes the address's stored point when the method isn't the shipping
module's or takes no point, refuses with `InputException` when the method needs a point and none,
or an unusable one, was posted (**Choose a pickup point for the selected delivery method.** /
**The chosen pickup point is not available. Choose another one.**), and otherwise looks the point
up with Polkurier and stores it with its label and whether it collects cash on delivery. An
address the post doesn't name keeps its method in Magento, so its point is left alone too.

The controller shows an exception's message and returns to the shipping step.

## Cash on delivery

The shipping module's `RestrictCashOnDeliveryObserver` (`payment_method_is_active`) looks at every
shipping address of the quote and turns the cash on delivery payment methods off when any of them
goes to a carrier or point that can't collect it.

When an address's carrier collects but its pickup point doesn't, the billing step says why after
its payment methods: `view/frontend/layout/multishipping_checkout_billing.xml` puts
`templates/point-refused-cod.phtml`, with `ViewModel\PointRefusedCod`, in Magento's
`payment_methods_after` container.

## The review step

`Magento\Multishipping\Block\Checkout\Overview::getShippingAddressRate($address)` gives the rate the
template prints as "carrier title (method title)". `Plugin\OverviewPlugin::afterGetShippingAddressRate()`
returns a clone of the shipping module's rates with **Delivery** as the carrier title when there
is none, and the method title extended with the address's stored point through the shipping
module's `Model\PickupPoint\PointDescriptionBuilder::describe()`, so the review reads as the order will. The
rate itself is never changed.

## The orders

`Multishipping::createOrders()` places one order per address.

1. `Plugin\CheckoutPlugin::beforeCreateOrders()` calls `PointSelectionRecorder::requirePoint()` for each
   address with one of the shipping module's methods: a method that needs a point without a stored
   one stops the checkout with the same message as on the shipping step. When the carrier list
   can't be read, the orders are let through rather than lost.
2. For each order, Magento dispatches `checkout_type_multishipping_create_orders_single` with
   `order`, `address` and `quote`, before the orders are saved. Two observers listen, in this
   order (`etc/frontend/events.xml`):
   - `Observer\TagOrderObserver` sets the quote address id on the order under
     `TagOrderObserver::FIELD_QUOTE_ADDRESS_ID` (`pickup_point_quote_address_id`), since Magento doesn't
     keep which address an order came from;
   - the shipping module's `Observer\DescribePickupPointObserver`, registered here for this event,
     adds the address's point to the order's shipping description before the order is saved and
     its e-mail sent, as it does for the one-page checkout on `sales_model_service_quote_submit_before`.
3. Once every order is saved, Magento dispatches `checkout_submit_all_after` with `orders` and
   `quote`. `Observer\CopyPointsToOrdersObserver` copies each tagged order's point from the quote
   address to the order (`OrderPointRepositoryInterface::copyFromQuote()`), provided the point's method is the
   order's. A failure is logged to the shipping module's channel (`var/log/polkurier/`), never
   shown, and doesn't stop the other orders. The one-page checkout's copy, which listens to the
   same event with a single `order`, ignores this dispatch.

From there, the orders are ordinary Polkurier orders: the shipping module's admin and REST API
ship them, and the stored point is proposed when they're shipped.

Next: [Extending the module](extending.md)
