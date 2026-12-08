<!--
 ~ Copyright (c) 2026 Polkurier.pl
 ~ Licensed under the MIT License, see LICENSE.md
-->
# Checkout

[User guide](README.md) › Checkout

## Shipping methods

On the **Select Shipping Method** step, each address lists your Polkurier carriers under a
**Delivery** heading, with your labels, prices and carrier logos.

## Pickup points

Next to each method that delivers to a parcel locker or pickup shop, there's a **Choose a pickup
point** button.

![The Select Shipping Method step, with Choose a pickup point buttons and a chosen point](images/shipping-methods.jpg)

- Until a point is chosen, **No pickup point chosen** shows above the button.
- The button selects the method and opens the same map as the regular checkout, near that
  address's postcode.
- Once a point is chosen, its id and address show above the button. The button lets the customer
  pick another one.
- If the customer switches an address to another method and back, the point chosen for it is still
  there.

**The customer can't continue to billing** while a selected method needs a point and none is
chosen. The page shows **Choose a pickup point for the selected delivery method.**

**A point that has closed, or that doesn't match the map's settings, is refused** with **The chosen
pickup point is not available. Choose another one.**

**For couriers that can also deliver to a point**, the button is there too, but choosing a point is
optional.

What the map shows, and which points can be chosen, is set in the shipping module's configuration,
under **Pickup point map**.

## Cash on delivery

Cash on delivery payment methods are hidden for the whole checkout when:

- any address is sent with a carrier that can't collect cash on delivery, or
- any chosen pickup point doesn't accept it. The billing step then says that the point doesn't
  accept cash on delivery, and that another point lets the customer pay on delivery.

## Review and the orders

On the **Review Order** step, each address shows its method with the chosen point, for example
"Delivery (Paczkomat InPost, pickup point WAW29HP (00-508 Warszawa, al. Jerozolimskie 31))".

Magento then places one order per address, each with its own point:

- **Customers** see the point in the order e-mails and in their account, as in the regular checkout.
- **In the admin**, it's under **Shipping & Handling Information** on the order page.
- **From there on**, the orders are shipped like any other Polkurier order. See **Shipping an order**
  (`docs/user-guide/shipping-an-order.md`) in the shipping module's guide.

Next: [Troubleshooting and limitations](troubleshooting.md)
