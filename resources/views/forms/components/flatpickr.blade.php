@php
    use Filament\Support\Facades\FilamentView;

    $datalistOptions = $getDatalistOptions();
    $extraAlpineAttributes = $getExtraAlpineAttributes();
    $hasTime = $hasTime();
    $id = $getId();
    $isDisabled = $isDisabled();
    $isReadOnly = $isReadOnly();
    $hasDate = $hasDate();
    $isPrefixInline = $isPrefixInline();
    $isSuffixInline = $isSuffixInline();
    $maxDate = $getMaxDate();
    $minDate = $getMinDate();
    $disabledDates = $getDisableDates();
    $prefixActions = $getPrefixActions();
    $prefixIcon = $getPrefixIcon();
    $prefixLabel = $getPrefixLabel();
    $suffixActions = $getSuffixActions();
    $suffixIcon = $getSuffixIcon();
    $suffixLabel = $getSuffixLabel();
    $statePath = $getStatePath();
    $attrs = $getFlatpickrAttributes();
    $livewireKey = method_exists($field, 'getLivewireKey') ? $field->getLivewireKey() : $id;
    $rangeEndStatePath = $hasRangeEndField() ? $getRangeEndStatePath() : null;
    $rangeEndEntangle = $rangeEndStatePath
        ? '$wire.' . $applyStateBindingModifiers("\$entangle('{$rangeEndStatePath}')")
        : 'null';
    $hasSplitRangeEnd = filled($rangeEndStatePath);

@endphp

<x-dynamic-component
        :component="$getFieldWrapperView()"
        :field="$field"
        :inline-label-vertical-alignment="\Filament\Support\Enums\VerticalAlignment::Center"
>
    @if ($isNative())
        <x-filament::input.wrapper
                :disabled="$isDisabled"
                :inline-prefix="$isPrefixInline"
                :inline-suffix="$isSuffixInline"
                :prefix="$prefixLabel"
                :prefix-actions="$prefixActions"
                :prefix-icon="$prefixIcon"
                :prefix-icon-color="$getPrefixIconColor()"
                :suffix="$suffixLabel"
                :suffix-actions="$suffixActions"
                :suffix-icon="$suffixIcon"
                :suffix-icon-color="$getSuffixIconColor()"
                :valid="! $errors->has($statePath)"
                :attributes="\Filament\Support\prepare_inherited_attributes($getExtraAttributeBag())"
        >
            <x-filament::input
                    :attributes="
                    \Filament\Support\prepare_inherited_attributes($getExtraInputAttributeBag())
                        ->merge($extraAlpineAttributes, escape: false)
                        ->merge([
                            'autofocus' => $isAutofocused(),
                            'disabled' => $isDisabled,
                            'id' => $id,
                            'inlinePrefix' => $isPrefixInline && (count($prefixActions) || $prefixIcon || filled($prefixLabel)),
                            'inlineSuffix' => $isSuffixInline && (count($suffixActions) || $suffixIcon || filled($suffixLabel)),
                            'list' => $datalistOptions ? $id . '-list' : null,
                            'max' => $hasTime ? $maxDate : ($maxDate ? \Carbon\Carbon::parse($maxDate)->toDateString() : null),
                            'min' => $hasTime ? $minDate : ($minDate ? \Carbon\Carbon::parse($minDate)->toDateString() : null),
                            'placeholder' => $getPlaceholder(),
                            'readonly' => $isReadOnly,
                            'required' => $isRequired() && (! $isConcealed()),
                            'step' => $getStep(),
                            'type' => $getType(),
                            $applyStateBindingModifiers('wire:model') => $statePath,
                            'x-data' => count($extraAlpineAttributes) ? '{}' : null,
                        ], escape: false)
                "
            />
        </x-filament::input.wrapper>
    @elseif ($hasSplitRangeEnd)
        <div
                wire:ignore
                wire:key="{{ $livewireKey }}.{{
                    substr(md5(serialize([
                        $disabledDates,
                        $isDisabled,
                        $isReadOnly,
                        $maxDate,
                        $minDate,
                        $hasTime,
                        $hasDate,
                        $attrs,
                        $rangeEndStatePath,
                    ])), 0, 64)
                }}"
                @if (FilamentView::hasSpaMode())
                    {{-- format-ignore-start --}}x-load="visible || event (ax-modal-opened) || event (modal-opened)"
                {{-- format-ignore-end --}}
                @else
                    x-load="visible || event (modal-opened) || event (opened-form-component-action-modal)"
                @endif
                x-load-css="[
                @js(\Filament\Support\Facades\FilamentAsset::getStyleHref('flatpickr-styles', \Coolsam\Flatpickr\FilamentFlatpickr::getPackageName())),
                @js(\Filament\Support\Facades\FilamentAsset::getStyleHref('flatpickr-theme', \Coolsam\Flatpickr\FilamentFlatpickr::getPackageName()))
                ]"
                x-load-src="{{ \Filament\Support\Facades\FilamentAsset::getAlpineComponentSrc('flatpickr', \Coolsam\Flatpickr\FilamentFlatpickr::getPackageName()) }}"
                x-data="flatpickrComponent($wire.{{ $applyStateBindingModifiers("\$entangle('{$statePath}')") }}, @js($attrs), {{ $rangeEndEntangle }})"
                {{
                    $attributes
                        ->merge($getExtraAttributes(), escape: false)
                        ->merge($getExtraAlpineAttributes(), escape: false)
                        ->class(['fi-fo-date-time-picker', 'fi-fo-flatpickr-range-end'])
                }}
        >
            <input x-ref="minDate" type="hidden" value="{{ $minDate }}" />
            <input x-ref="maxDate" type="hidden" value="{{ $maxDate }}" />
            <input
                    x-ref="disabledDates"
                    type="hidden"
                    value="{{ json_encode($disabledDates) }}"
            />
            {{-- Flatpickr host stays hidden so Start/End can show displayFormat without fighting dateFormat --}}
            <input
                    type="text"
                    x-ref="pickerInput"
                    class="fi-fo-flatpickr-range-end-host"
                    tabindex="-1"
                    aria-hidden="true"
                    readonly
            />

            <x-filament::input.wrapper
                    :disabled="$isDisabled"
                    :inline-prefix="$isPrefixInline"
                    :prefix="$prefixLabel"
                    :prefix-actions="$prefixActions"
                    :prefix-icon="$prefixIcon"
                    :prefix-icon-color="$getPrefixIconColor()"
                    :valid="! $errors->has($statePath)"
                    :attributes="\Filament\Support\prepare_inherited_attributes($getExtraAttributeBag())->class(['fi-fo-flatpickr-range-end-start'])"
            >
                <x-filament::input
                        :attributes="
                    \Filament\Support\prepare_inherited_attributes($getExtraInputAttributeBag())
                        ->merge($extraAlpineAttributes, escape: false)
                        ->merge([
                            'autofocus' => $isAutofocused(),
                            'disabled' => $isDisabled,
                            'id' => $id,
                            'x-ref' => 'rangeStartInput',
                            'inlinePrefix' => $isPrefixInline && (count($prefixActions) || $prefixIcon || filled($prefixLabel)),
                            'placeholder' => $getPlaceholder() ?: 'Start',
                            'readonly' => $isReadOnly || (! $getAllowInput()),
                            'required' => $isRequired() && (! $isConcealed()),
                        ], escape: false)
                "
                />
            </x-filament::input.wrapper>

            <span class="fi-fo-flatpickr-range-end-separator" aria-hidden="true">to</span>

            <x-filament::input.wrapper
                    :disabled="$isDisabled"
                    :inline-suffix="$isSuffixInline"
                    :suffix="$suffixLabel"
                    :suffix-actions="$suffixActions"
                    :suffix-icon="$suffixIcon"
                    :suffix-icon-color="$getSuffixIconColor()"
                    :valid="! $errors->has($rangeEndStatePath)"
                    :attributes="\Filament\Support\prepare_inherited_attributes($getExtraAttributeBag())->class(['fi-fo-flatpickr-range-end-end'])"
            >
                <x-filament::input
                        :attributes="
                    \Filament\Support\prepare_inherited_attributes($getExtraInputAttributeBag())
                        ->merge([
                            'disabled' => $isDisabled,
                            'id' => $id . '-end',
                            'x-ref' => 'rangeEndInput',
                            'inlineSuffix' => $isSuffixInline && (count($suffixActions) || $suffixIcon || filled($suffixLabel)),
                            'placeholder' => 'End',
                            'readonly' => $isReadOnly || (! $getAllowInput()),
                        ], escape: false)
                "
                />
            </x-filament::input.wrapper>
        </div>
    @else
        <x-filament::input.wrapper
                :disabled="$isDisabled"
                :inline-prefix="$isPrefixInline"
                :inline-suffix="$isSuffixInline"
                :prefix="$prefixLabel"
                :prefix-actions="$prefixActions"
                :prefix-icon="$prefixIcon"
                :prefix-icon-color="$getPrefixIconColor()"
                :suffix="$suffixLabel"
                :suffix-actions="$suffixActions"
                :suffix-icon="$suffixIcon"
                :suffix-icon-color="$getSuffixIconColor()"
                :valid="! $errors->has($statePath)"
                :attributes="\Filament\Support\prepare_inherited_attributes($getExtraAttributeBag())"
        >
            <div
                    wire:ignore
                    wire:key="{{ $livewireKey }}.{{
                        substr(md5(serialize([
                            $disabledDates,
                            $isDisabled,
                            $isReadOnly,
                            $maxDate,
                            $minDate,
                            $hasTime,
                            $hasDate,
                            $attrs,
                        ])), 0, 64)
                    }}"
                    @if (FilamentView::hasSpaMode())
                        {{-- format-ignore-start --}}x-load="visible || event (ax-modal-opened) || event (modal-opened)"
                    {{-- format-ignore-end --}}
                    @else
                        x-load="visible || event (modal-opened) || event (opened-form-component-action-modal)"
                    @endif
                    x-load-css="[
                    @js(\Filament\Support\Facades\FilamentAsset::getStyleHref('flatpickr-styles', \Coolsam\Flatpickr\FilamentFlatpickr::getPackageName())),
                    @js(\Filament\Support\Facades\FilamentAsset::getStyleHref('flatpickr-theme', \Coolsam\Flatpickr\FilamentFlatpickr::getPackageName()))
                    ]"
                    x-load-src="{{ \Filament\Support\Facades\FilamentAsset::getAlpineComponentSrc('flatpickr', \Coolsam\Flatpickr\FilamentFlatpickr::getPackageName()) }}"
                    x-data="flatpickrComponent($wire.{{ $applyStateBindingModifiers("\$entangle('{$statePath}')") }}, @js($attrs), null)"
                    {{
                        $attributes
                            ->merge($getExtraAttributes(), escape: false)
                            ->merge($getExtraAlpineAttributes(), escape: false)
                            ->class(['fi-fo-date-time-picker'])
                    }}
            >
                <input x-ref="minDate" type="hidden" value="{{ $minDate }}" />

                <input x-ref="maxDate" type="hidden" value="{{ $maxDate }}" />

                <input
                        x-ref="disabledDates"
                        type="hidden"
                        value="{{ json_encode($disabledDates) }}"
                />

                <x-filament::input
                        :attributes="
                    \Filament\Support\prepare_inherited_attributes($getExtraInputAttributeBag())
                        ->merge($extraAlpineAttributes, escape: false)
                        ->merge([
                            'autofocus' => $isAutofocused(),
                            'disabled' => $isDisabled,
                            'id' => $id,
                            'x-ref' => 'input',
                            'x-model' => 'state',
                            'inlinePrefix' => $isPrefixInline && (count($prefixActions) || $prefixIcon || filled($prefixLabel)),
                            'inlineSuffix' => $isSuffixInline && (count($suffixActions) || $suffixIcon || filled($suffixLabel)),
                            'max' => $hasTime ? $maxDate : ($maxDate ? \Carbon\Carbon::parse($maxDate)->toDateString() : null),
                            'min' => $hasTime ? $minDate : ($minDate ? \Carbon\Carbon::parse($minDate)->toDateString() : null),
                            'placeholder' => $getPlaceholder(),
                            'readonly' => $isReadOnly || (! $getAllowInput()),
                            'required' => $isRequired() && (! $isConcealed()),
                            $applyStateBindingModifiers('wire:model') => $statePath,
                            'x-data' => count($extraAlpineAttributes) ? '{}' : null,
                        ], escape: false)
                "
                />
            </div>
        </x-filament::input.wrapper>
    @endif

    @if ($datalistOptions)
        <datalist id="{{ $id }}-list">
            @foreach ($datalistOptions as $option)
                <option value="{{ $option }}" />
            @endforeach
        </datalist>
    @endif
</x-dynamic-component>
