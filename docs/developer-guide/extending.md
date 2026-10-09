<!--
 ~ Copyright (c) 2026 Polkurier.pl
 ~ Licensed under the MIT License, see LICENSE.md
-->
# Extending the module

[Developer guide](README.md) › Extending the module

## The picker's template and styles

Override `Polkurier_Multishipping::pickup-point.phtml` in your theme to change the picker's
markup. Keep the pieces the script looks for: the hidden input `pickup_point[<address id>]`, the
`<template data-role="choice">`, and inside it `[data-role="point-label"]` and
`[data-role="choose-point"]`. Override `Polkurier_Multishipping::css/pickup-point.css` to change
the layout; the shipping module's `Polkurier_Shipping::css/pickup-point.css`, which the layout
loads first, styles the map and the point itself.

## Your own multi-address shipping template

The picker is rendered through
`Magento\Multishipping\Block\Checkout\Shipping::getItemsBoxTextAfter($address)`. A theme that
replaces `Magento_Multishipping::checkout/shipping.phtml` must keep that call, or the pickers won't
show. The logos script works on any template whose method radios are named
`shipping_method[<address id>]` and labelled with `<label for="...">`.

## Reacting to the points

Observe `checkout_type_multishipping_create_orders_single` after this module's observers (the order
has `pickup_point_quote_address_id` by then), or `checkout_submit_all_after`, to work with the
orders and their points. The points themselves are read through the shipping module's
`Polkurier\Shipping\Api\OrderPointRepositoryInterface::getForOrder()`.

## Changing what's stored

The shipping module's `Polkurier\Shipping\Model\PickupPoint\PointSelectionRecorder` validates and
stores a point; a plugin on it applies to both checkouts.

Next: [Tests](tests.md)
