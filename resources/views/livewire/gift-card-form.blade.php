<div class="square-gift-card">
    @if($available)
        <div class="border rounded p-3 mb-3">
            <h6 class="mb-2">@lang('cupnoodles.squaregiftcards::default.text_title')</h6>

            @if($applied)
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <div>
                        <i class="fa fa-gift me-1"></i>
                        @if($last4)
                            {{ sprintf(lang('cupnoodles.squaregiftcards::default.text_gift_card_ending'), $last4) }}:
                        @endif
                        <strong>-{{ currency_format($appliedAmount) }}</strong>
                        <div class="small text-muted">
                            {{ sprintf(lang('cupnoodles.squaregiftcards::default.text_card_covers'), currency_format($cardAmount)) }}
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-light" wire:click="remove" wire:loading.attr="disabled">
                        @lang('cupnoodles.squaregiftcards::default.button_remove')
                    </button>
                </div>
            @else
                <div
                    wire:ignore
                    x-data
                    x-init="window.squareGiftCard?.mount($el, $wire, @js(['appId' => $appId, 'locationId' => $locationId, 'errorMessage' => lang('cupnoodles.squaregiftcards::default.error_card_form')]))"
                >
                    <div data-square-gift-card-field></div>
                    <button type="button" class="btn btn-outline-primary w-100" data-square-gift-card-apply>
                        @lang('cupnoodles.squaregiftcards::default.button_apply')
                    </button>
                </div>
            @endif

            @if($errorMessage)
                <div class="text-danger small mt-2" role="alert">{{ $errorMessage }}</div>
            @endif
        </div>
    @endif
</div>
