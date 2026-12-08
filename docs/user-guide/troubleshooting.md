<!--
 ~ Copyright (c) 2026 Polkurier.pl
 ~ Licensed under the MIT License, see LICENSE.md
-->
# Troubleshooting and limitations

[User guide](README.md) › Troubleshooting and limitations

## Troubleshooting

**There's no "Choose a pickup point" button.** Check whether the same carrier has the button in the
regular checkout.

- If it doesn't, the cause is in the shipping module. See the **Troubleshooting** chapter of its
  user guide (`docs/user-guide/troubleshooting.md` in that package).
- If it does,
  [check the add-on and the theme](../developer-guide/installation.md#when-the-picker-doesnt-show).

**The customer is sent back to the shipping step with "Choose a pickup point for the selected
delivery method."** An address has a method that needs a point, but no point was chosen. The page
normally stops the customer before that. If it doesn't, something on the page isn't working (see
[When the picker doesn't show](../developer-guide/installation.md#when-the-picker-doesnt-show)).

**The point is on the review page but not on the order.** The order still went through. Choose the
point when you ship the order. The reason is in Magento's `var/log/exception.log`.

**The methods look misaligned, or the button is very large.** The add-on is styled for Magento's own
multi-address checkout pages. A theme that changes them may need
[its own adjustments](../developer-guide/extending.md).

## Known limitations

- **One point per address and method.** A customer who wants two parcels for one address sent to
  two different lockers has to check out twice.
- **Only the selected method's point is kept.** If the page is reloaded, points chosen for methods
  that weren't selected are forgotten.
- **Only Magento's own multi-address checkout is supported.** Themes with a checkout of their own
  (Hyvä, one-step checkouts) aren't.

## Removing the add-on

Customers can still check out with multiple addresses afterwards, but can't choose a pickup point
for an address. Carriers that deliver only to lockers or pickup points still show in that checkout,
so customers could pick them without a point. If you offer such carriers, either switch them off or
keep the add-on.

Orders already placed keep their points.

