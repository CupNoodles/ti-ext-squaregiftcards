# Square Gift Cards for TastyIgniter

Let customers pay for part or all of an online order with a **Square gift card**: the same gift
cards you sell and redeem in your Square point of sale.

At checkout, customers enter their gift card in Square's own card field, above the payment methods.
The order total goes down by what the card covers, and they pay the rest (if any) with any of your
payment methods. Card numbers go straight to Square and never reach your site.

> Using TastyIgniter v3? Use the [`v3` branch](https://github.com/CupNoodles/ti-ext-squaregiftcards/tree/v3).

## Requirements

- TastyIgniter v4.5 or later, with the Cart and PayRegister extensions (installed by default)
- A Square account that accepts Square gift cards, and TastyIgniter's **Square** payment method set
  up with your Square application ID, access token and location ID (**System > Settings >
  Payments > Square**). This extension uses the same credentials. The access token needs the
  `PAYMENTS_WRITE` permission.
- TastyIgniter's scheduler running from cron, to release holds on abandoned orders (see below):
  `* * * * * cd /path-to-your-site && php artisan schedule:run >> /dev/null 2>&1`
- A theme using TastyIgniter's standard checkout form, such as Orange or a child theme of it. No theme
  changes are needed.

## Installation

### From GitHub (git clone)

From your TastyIgniter root folder, clone the extension into `extensions/cupnoodles/squaregiftcards`.
The folder name matters: TastyIgniter finds extensions at `extensions/<vendor>/<name>`.

```bash
git clone https://github.com/CupNoodles/ti-ext-squaregiftcards.git extensions/cupnoodles/squaregiftcards
php artisan igniter:up
```

To update later:

```bash
cd extensions/cupnoodles/squaregiftcards
git pull
cd ../../..
php artisan igniter:up
```

### With Composer, from GitHub

```bash
composer config repositories.cupnoodles-squaregiftcards vcs https://github.com/CupNoodles/ti-ext-squaregiftcards
composer require cupnoodles/ti-ext-squaregiftcards:dev-master
php artisan igniter:up
```

Once a version is tagged, you can require `^4.0` instead of `dev-master`.

### Upgrading from v3

- Remove the `squareGiftCardForm` component from your theme's checkout page: the gift card box is
  now added to the checkout form automatically.
- The separate Square credentials in the old gift card settings are no longer used: set up the
  Square payment method instead (see Requirements).
- Turn gift cards on again in **System > Settings > Square Gift Cards**.

## Setting up

1. Set up and enable the **Square** payment method (see Requirements). Use **Test** mode with your
   Square sandbox credentials first.
2. In **System > Settings > Square Gift Cards**, turn on **Accept Square gift cards at checkout**. If
   you have more than one Square payment method, choose which one to use.

The gift card box is shown on the checkout whenever Square is one of the order's payment methods.
If a location's checkout settings don't offer Square, or another extension takes Square off an order
(eg. orders that can only be paid in store), gift cards aren't offered either.

## How it works

1. **Apply**: the customer enters their card and clicks **Apply gift card**. The extension asks
   Square to hold the order total on the card; Square approves up to the card's balance, which tells
   us how much the card covers. The hold is released straight away. The order shows a "Gift card
   ending 1234" line.
2. **Place order**: before the rest of the order is paid, the card is authorized (held) for its line.
3. **Paid**: once the order's payment goes through, the gift card payment is completed (captured).
   If the card covers the whole order, that happens straight away.
4. **Not paid**: if the customer changes the order so the card amount changes, the hold is released
   and they're asked to apply the card again. Holds on orders that aren't paid within an hour (eg.
   the card payment for the rest failed and the customer left) are released by the scheduler.

Each step is recorded in the order's **payment attempts** in the admin, with Square's payment ID. If
a gift card payment couldn't be completed, it says so there: check the payment in your Square
dashboard.

Refunds of gift card payments are made in Square.

## Testing in the sandbox

With the Square payment method in **Test** mode, use Square's test gift card number
**7783 3200 0000 0000** (the sandbox doesn't accept other gift card numbers). Square doesn't
document its balance; it's reported to be $1.00, so it normally covers part of an order and you pay
the rest with a test card number
([Square's test values](https://developer.squareup.com/docs/devtools/sandbox/payments)).

## Running the tests

The tests use a fake Square API, so they never contact Square:

```bash
composer install
vendor/bin/pest
```

## License

MIT. See [LICENSE](LICENSE).
