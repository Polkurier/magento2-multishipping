<!--
 ~ Copyright (c) 2026 Polkurier.pl
 ~ Licensed under the MIT License, see LICENSE.md
-->
# Polkurier for Magento's multi-address checkout

Lets customers choose a parcel locker or pickup point for each address in Magento's multi-address
checkout (**Check Out with Multiple Addresses**). It's an add-on to the Polkurier shipping module,
`polkurier/magento2-shipping`, for stores that offer that checkout.

- Each method that delivers to a locker or pickup shop gets a **Choose a pickup point** button,
  for every address. It opens the same map as the regular checkout.
- The customer can't continue while an address needs a point and has none.
- Each of the resulting orders carries its own point, named in its shipping method as in the
  regular checkout.
- Carrier logos show in front of the method names, under a **Delivery** heading.

## Installation

Requires Magento Open Source or Adobe Commerce 2.4.7 or later with `Magento_Multishipping`
enabled, the shipping module `polkurier/magento2-shipping`, and PHP 8.3, 8.4 or 8.5. Install it
with Composer:

```bash
composer require polkurier/magento2-multishipping
```

Then follow the steps in the [developer guide](docs/developer-guide/installation.md).

## Documentation

- [User guide](docs/user-guide/README.md): what customers see, troubleshooting
- [Developer guide](docs/developer-guide/README.md): installation, how the module works and how to
  extend it

## License

MIT, see [LICENSE.md](LICENSE.md).
