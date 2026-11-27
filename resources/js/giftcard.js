/*
 * Square's gift card field on the checkout. Card numbers go straight to Square; the site only
 * gets single-use payment tokens: one to see how much the card covers, one to charge it when the
 * order is placed.
 */
window.squareGiftCard = {
    async mount(el, $wire, options) {
        const field = el.querySelector('[data-square-gift-card-field]');
        const button = el.querySelector('[data-square-gift-card-apply]');

        if (!window.Square) {
            $wire.showError(options.errorMessage);
            return;
        }

        let giftCard;
        try {
            const payments = window.Square.payments(options.appId, options.locationId);
            giftCard = await payments.giftCard();
            await giftCard.attach(field);
        } catch (e) {
            console.error('Square gift card field', e);
            $wire.showError(options.errorMessage);
            return;
        }

        const tokenize = async () => {
            const result = await giftCard.tokenize();
            if (result.status !== 'OK') {
                throw new Error(result.errors ? result.errors.map((error) => error.message).join(' ') : result.status);
            }
            return result.token;
        };

        button.addEventListener('click', async () => {
            button.disabled = true;
            try {
                const checkToken = await tokenize();
                const payToken = await tokenize();
                await $wire.apply(checkToken, payToken);
            } catch (e) {
                $wire.showError(e.message || options.errorMessage);
            } finally {
                button.disabled = false;
            }
        });
    },
};

// Totals elsewhere on the page (Orange's checkout and cart box) show the gift card line
(function () {
    const listen = () => window.Livewire.on('square-gift-card:changed', () => {
        window.Livewire.all().forEach((component) => {
            const name = component.name || '';
            if (name.startsWith('igniter-orange::checkout') || name.startsWith('igniter-orange::cart-box')) {
                component.$wire.$refresh();
            }
        });
    });

    if (window.Livewire) {
        listen();
    } else {
        document.addEventListener('livewire:init', listen);
    }
})();
