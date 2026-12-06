@php
    /** @var \TimeZHero\FilamentEmailPreviews\Mailables\EmailPreview|null $preview */
    /** @var bool $failed */
@endphp

<div
    wire:ignore
    x-data="{ subject: @js($preview?->subject), html: @js($preview?->html), failed: @js($failed) }"
    x-on:{{ $event }}.window="subject = $event.detail.subject; html = $event.detail.html; failed = $event.detail.failed"
    x-show="html !== null || failed"
    x-cloak
>
    <div x-show="failed">
        <x-filament::callout
            color="warning"
            icon="heroicon-o-exclamation-triangle"
            :heading="__('The email could not be rendered')"
            :description="__('Please check the parameters.')"
        />
    </div>

    <div x-show="html !== null">
        <x-filament::section>
            <x-slot name="heading">
                <span style="display: flex; align-items: center; gap: 0.5rem;">
                    <x-filament::badge color="gray">{{ __('Subject') }}</x-filament::badge>
                    <span x-text="subject"></span>
                </span>
            </x-slot>

            {{-- An empty sandbox attribute blocks scripts, forms and same-origin access: email content can carry user data. --}}
            <iframe
                x-bind:srcdoc="html"
                sandbox
                referrerpolicy="no-referrer"
                title="{{ __('Email preview') }}"
                style="width: 100%; height: 75vh; border: 0; background: #fff;"
            ></iframe>
        </x-filament::section>
    </div>
</div>
