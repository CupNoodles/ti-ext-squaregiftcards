## Square Gift Cards

> **Known issues (TastyIgniter v3 version). Do not use this version on a live shop.** It is no
> longer maintained. For TastyIgniter v4, use the `master` branch, which redoes the payment flow.
>
> - **Gift cards are most likely never charged.** Checkout only charges the card when the gift card
>   order total is greater than zero, but the gift card is stored as a negative (discount) total, so
>   the charge is skipped. The customer gets the discount and the card keeps its balance.
> - **Charges that do go through are never completed.** Square requires gift card payments to be
>   made with `autocomplete` off, and this version never calls Square's CompletePayment. Square
>   cancels uncompleted payments after its delay (7 days by default), so the balance goes back on
>   the card.
> - The gift card is charged before the main payment, so a declined main payment leaves a gift card
>   hold behind.
> - The card token from applying the gift card may be reused at checkout, although Square tokens are
>   normally single-use.
> - The "enable" setting only hides the form; the Square scripts still load when it is off.
>
> If you ran this version, check your Square dashboard for gift card payments that were never
> completed.

This is a pre-release and hasn't been tested on a live shop yet! YMMV use at your own risk.

Square Gift Cards allows you to accept gift card information at checkout, and checks against Square to see what balance remains for the gift card in question. 

### Dependancies

This plugin uses a custom curl wrapper to send manually constructed API requests to the Square Connect V2 endpoint. As such, it's not supported as party of the Omnipay system, and has it's own set of API credentials to be set in Settings => Square Gift Card Settings (though they can be the same as what's used in payregister). 

This plugin is written and tested against Square Connect API version 2021-05-13, which can be set in your Square Developer console.


### Installation

Clone these files into `extensions/cupnoodles/squaregiftcards/`. 

### Usage 

Note that as of the 2021-05-13 API, Square only supports a very limited set of testing nonces (see the full list at https://developer.squareup.com/docs/testing/test-values). Until that's updated, the only way to develop your checkout process (specifically what happens when you have a gift card that doesn't cover the order value) is to set the plugin to production mode. 


