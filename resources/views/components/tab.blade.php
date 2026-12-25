@props([
    'key',
    'active' => false,
])

{{-- The tabs component around this pane replaces "wb-tabs-pending" by its own id. --}}
@php($tabKey = substr(md5((string) $key), 0, 8))
@php($active = \Rishadblack\WireBootstrap\Support\FieldState::boolean($active))

<div
    data-wb-tab="{{ $key }}"
    @class(['tab-pane', 'active show' => $active])
    x-bind:class="paneClass($el)"
    role="tabpanel"
    {{ $attributes->merge(['id' => 'wb-tabs-pending-pane-'.$tabKey, 'aria-labelledby' => 'wb-tabs-pending-tab-'.$tabKey, 'tabindex' => '0']) }}
>{{ $slot }}</div>
