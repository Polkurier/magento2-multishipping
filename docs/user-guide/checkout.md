<!--
 ~ Copyright (c) 2026 Polkurier.pl
 ~ All Rights Reserved
-->
# Checkout

[User guide](README.md) › Checkout

## Shipping methods

On the **Select Shipping Method** step, each address lists the delivery methods it qualifies for.
The methods you offer through Polkurier appear under a neutral **Delivery** heading, with your
labels and prices, and with the carrier's logo in front of the name if you uploaded one. The
Polkurier name appears nowhere, as in the regular checkout.

## Pickup points

Beside each method that delivers to a parcel locker or a pickup shop, there's a **Choose a pickup
point** button, in a column of its own next to the method names, with **No pickup point chosen**
above it until a point is picked. The button opens the same map as the regular checkout, centred
on that address's postcode, and selects the method at the same time. Once a point is chosen, its
id and address replace **No pickup point chosen**, and the button lets the customer pick another.

Each method keeps the point chosen for it while the customer is on the step: switching an address
to another method and back finds its point still there. When the step is submitted, only the point
of the method actually selected for each address is kept.

The customer can't continue to billing while a selected method needs a point and none is chosen:
the page stays on the shipping step with **Choose a pickup point for the selected delivery
method.** The point is also checked with Polkurier when the methods are saved. A point that has
closed, or that doesn't do what the map shows points for, is refused with **The chosen pickup
point is not available. Choose another one.** Both checks happen again when the orders are placed.

A method that can deliver to a point but doesn't have to (a courier that also serves pickup
shops, for example) gets the button too, and the customer may leave the point out.

What the map shows, and which points count as usable, is set on the shipping module's
configuration page under **Pickup point map**.

## Cash on delivery

Cash on delivery payment methods are hidden for the whole checkout when any address goes to a
carrier that can't collect cash on delivery. When the carriers can, but a pickup point chosen
doesn't accept it, they're hidden too, and the billing step notes that the point doesn't accept
cash on delivery and that another point lets the customer pay on delivery. This is the
shipping module's rule; it looks at every address of a multi-address checkout.

## Review and the orders

On the **Review Order** step, each address shows its method as **Delivery (your label)**, with the
chosen point named after the label, for example "Delivery (Paczkomat InPost, pickup point WAW01A
(ul. Prosta 1, 00-001 Warszawa))".

Magento places one order per address. Each order carries its own point: it's named in the order's
shipping method description, exactly as in the regular checkout, so customers see it in the order
e-mails and in their account, and you see it under **Shipping & Handling Information** on the
order page. From there on, the orders are shipped like any other Polkurier order; see
**Shipping an order** (`docs/user-guide/shipping-an-order.md`)
in the shipping module's guide.

Next: [Troubleshooting and limitations](troubleshooting.md)
