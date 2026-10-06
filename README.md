<!--
 ~ Copyright (c) 2026 Polkurier.pl
 ~ All Rights Reserved
-->
# Polkurier for Magento's multi-address checkout

Pickup points in Magento's multi-address checkout (**Check Out with Multiple Addresses**) for the
Polkurier shipping module, `polkurier/magento2-shipping`.

- A **Choose a pickup point** button beside each method that delivers to a parcel locker or
  pickup shop, for every address, opening the same map as the regular checkout.
- The customer can't continue while an address needs a point and has none.
- Each of the resulting orders carries its own point, named in its shipping description as in the
  regular checkout.
- Carrier logos in front of the method names, and a neutral heading for the methods: the
  Polkurier name never reaches the storefront.

It's a bridge between the shipping module and Magento's `Magento_Multishipping`, kept apart
because many stores disable or remove the multi-address checkout. Install it only if you use that
checkout.

```bash
composer require polkurier/magento2-multishipping
bin/magento module:enable Polkurier_Multishipping
bin/magento setup:upgrade
```

Requires Magento Open Source or Adobe Commerce 2.4.7 or later with `Magento_Multishipping`
enabled, the shipping module `polkurier/magento2-shipping`, and PHP 8.3, 8.4 or 8.5.

## Documentation

- [User guide](docs/user-guide/README.md): installation, what customers see, troubleshooting
- [Developer guide](docs/developer-guide/README.md): how the module works and how to extend it
