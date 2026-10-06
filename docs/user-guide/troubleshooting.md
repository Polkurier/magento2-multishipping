<!--
 ~ Copyright (c) 2026 Polkurier.pl
 ~ All Rights Reserved
-->
# Troubleshooting and limitations

[User guide](README.md) › Troubleshooting and limitations

## Troubleshooting

**There's no "Choose a pickup point" button.** Check, in this order:

- the module is enabled (`bin/magento module:status Polkurier_Multishipping`), and the static
  files were deployed after installing it;
- the same carrier gets a button in the regular checkout: if not, the cause is in the shipping
  module (the map can't be used, or the carrier doesn't deliver to points), and its
  **Troubleshooting** chapter (`docs/user-guide/troubleshooting.md` in that package) applies;
- your theme doesn't replace the multi-address shipping step's template with one that leaves out
  the slot the button is rendered in (see the
  [developer guide](../developer-guide/how-it-works.md#the-shipping-step)).

**The customer is sent back to the shipping step with "Choose a pickup point for the selected
delivery method."** An address was given a method that needs a point without one. The browser
stops this before submitting; if it happens anyway, a script on the page is failing: look at the
browser console.

**The point is on the review page but not on the order.** The shipping module's log,
`var/log/polkurier/YYYY-MM-error.log`, records a point that couldn't be copied to an order, with the
order number and the reason.

**Methods look misaligned or the button is huge.** The module's styles expect Magento's own
multi-address checkout templates (Luma). A theme that changes them may need its own adjustments;
override the module's `pickup-point.css`.

## Known limitations

- **One point per address and method.** A customer who wants two parcels from one address to go to
  two different lockers has to check out twice.
- **Points are kept per browser page.** A point chosen for a method that wasn't selected when the
  step was submitted is forgotten when the page is reloaded; only the selected method's point is
  stored.
- **Logos appear only for the shipping module's carriers.** Other carriers' methods are printed as
  Magento prints them.
- **Themes with their own multi-address checkout** (Hyvä, one-step checkouts) aren't supported;
  the module relies on Magento's block-based multi-address templates.
