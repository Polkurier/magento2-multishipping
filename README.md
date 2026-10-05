# Polkurier for Magento's multi-address checkout

Pickup points in Magento's multi-address checkout (**Check Out with Multiple Addresses**) for the
Polkurier shipping module, `polkurier/magento2-shipping`.

It's a bridge between that module and Magento's `Magento_Multishipping`, kept apart because many
stores disable or remove the multi-address checkout. Install it only if you use that checkout.

## Installation

```bash
composer require polkurier/magento2-multishipping
```

```bash
bin/magento module:enable Polkurier_Multishipping
```

```bash
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile`,
`bin/magento setup:static-content:deploy` and `bin/magento cache:flush`.

## What it does

Each method that delivers to a pickup point has a **Choose a pickup point** button beside it, in a column of their own, as in
the regular checkout; choosing a point selects the method too. Each method keeps its own point, so
switching to another method and back finds it still chosen. The customer can't continue until
every address whose selected method needs a point has one. Each of the resulting orders carries its own point, named in its shipping description
as in the regular checkout. Polkurier methods get a neutral heading, never the Polkurier name,
and carrier logos are shown in front of the method names.

## How it works

The multi-address checkout is block-based, not knockout, so it has its own pieces. Everything else
(storing points per quote address, the map, the map configuration, the styles, describing the
point on the order, cash on delivery limits) is the main module's.

- `Plugin\ShippingStepPlugin` renders `Block\PickupPoint` under each address, through the shipping
  step's `getItemsBoxTextAfter()` slot, and gives Polkurier methods a neutral heading. The
  picker's configuration is the main module's `MapConfigProvider::getMapConfig()` with the
  address's point, plus the address id and its postcode. The widget
  (`view/frontend/web/js/pickup-point.js`) puts a copy of the block's choice beside each point
  method's label and posts the selected method's point as `pickup_point[<address id>]`.
- `Observer\CapturePostedPointsObserver` (`checkout_controller_multishipping_shipping_post`) takes the
  posted points into `Model\PostedPoints`, and `Plugin\CheckoutPlugin` stores and checks them in
  `setShippingMethods()`, through the main module's `PointSelection`, and requires them again in
  `createOrders()`. The model plugin doesn't read the request itself.
- `Plugin\OverviewPlugin` gives the review step's methods the same heading and the chosen point.
- `Observer\TagOrderObserver` notes each order's quote address, which Magento doesn't keep, and
  `Observer\CopyPointsToOrdersObserver` (`checkout_submit_all_after`) copies the points once the orders are
  saved. The main module's `Observer\DescribePickupPointObserver` is registered on
  `checkout_type_multishipping_create_orders_single` to name each order's point.
- `Block\MethodLogos` hands a code-to-URL map to `view/frontend/web/js/method-logos.js`, which
  puts each logo in front of its method's label, since that checkout prints method titles as
  escaped text.

To change the picker, override `Polkurier_Multishipping::pickup-point.phtml` in your theme. Keep
the Polkurier name off the storefront.
