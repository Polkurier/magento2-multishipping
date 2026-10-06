<!--
 ~ Copyright (c) 2026 Polkurier.pl
 ~ All Rights Reserved
-->
# Polkurier for Magento's multi-address checkout: user guide

This guide is for store owners and the people who run the store. It covers the add-on module that
brings Polkurier pickup points to Magento's multi-address checkout (**Check Out with Multiple
Addresses**).

The module adds to the Polkurier shipping module, `polkurier/magento2-shipping`. Everything about
carriers, prices, the pickup point map and shipping orders is in that module's
user guide (`docs/user-guide` in that package);
this one only describes what's different when a customer ships to several addresses at once.

If you're a developer and want to know how the module is put together, see the
[developer guide](../developer-guide/README.md).

## Chapters

1. [Installation](installation.md): requirements, installing, updating and removing the module
2. [Checkout](checkout.md): what your customers see, and what ends up on their orders
3. [Troubleshooting and limitations](troubleshooting.md)

## The short version

1. Set up the Polkurier shipping module first: connect your account, switch on carriers, and check
   that the pickup point map opens in the regular checkout.
2. Install this module and run `setup:upgrade`.
3. Put two items in a cart, choose **Check Out with Multiple Addresses**, ship each to a different
   address and pick a locker or pickup point for one of them.

There's nothing to configure: the module follows the shipping module's settings.
