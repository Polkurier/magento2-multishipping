<!--
 ~ Copyright (c) 2026 Polkurier.pl
 ~ Licensed under the MIT License, see LICENSE.md
-->
# Polkurier for Magento's multi-address checkout: user guide

This add-on lets customers choose a parcel locker or pickup point for each address when they use
**Check Out with Multiple Addresses**. It's for stores that use the Polkurier shipping module,
connected to their Polkurier account, and offer that checkout. Stores that don't offer it don't need
the add-on: the regular checkout gets pickup points from the shipping module alone.

The add-on has no settings of its own: it follows the shipping module's. It comes in English and
Polish.

Carriers, prices, the pickup point map and shipping orders are covered by the Polkurier shipping
module's user guide (`docs/user-guide` in that package).

See also the [developer guide](../developer-guide/README.md).

## Chapters

1. [Checkout](checkout.md): what your customers see, and what ends up on their orders
2. [Troubleshooting and limitations](troubleshooting.md)

## The short version

1. Set up the Polkurier shipping module first: connect your account, switch on carriers, and check
   that customers can choose a pickup point in the regular checkout.
2. Test the add-on: put two items in a cart, choose **Check Out with Multiple Addresses**, send each
   item to a different address and pick a pickup point for one of them.

