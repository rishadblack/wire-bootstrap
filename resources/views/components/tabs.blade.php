{{--
    Bootstrap tabs driven by Alpine `wbTabs`: the arrow keys, Home and End move between them. Every instance
    gets its own ids; pass `id` when the same tabs repeat in a list that can change order. In a custom `nav`
    slot, call `select('key')` and `isActive('key')` from your own buttons.
--}}
@props([
    'id' => null,
    'items' => null,
    'default' => null,
    'resetOnModalOpen' => true,
    'nav' => null,
])

@php
    $normalizedItems = \Rishadblack\WireBootstrap\Support\Options::normalize($items);
    $default ??= $normalizedItems[0]['value'] ?? null;
    $resetOnModalOpen = \Rishadblack\WireBootstrap\Support\FieldState::boolean($resetOnModalOpen, true);

    if (! filled($id)) {
        // The same on every render, so Livewire's morph keeps the elements. Equal tabs in one component are numbered.
        $component = app('livewire')->current();
        $hash = substr(md5(($component ? $component->getId() : '').json_encode(array_column($normalizedItems, 'value'))), 0, 8);
        $number = request()->attributes->getInt('wb-tabs-'.$hash) + 1;
        request()->attributes->set('wb-tabs-'.$hash, $number);
        $id = 'wb-tabs-'.$hash.($number > 1 ? '-'.$number : '');
    }

    // The panes rendered before this view did, so they carry a stand-in for the id.
    $panes = str_replace('wb-tabs-pending', $id, (string) $slot);
@endphp

<div
    x-data="wbTabs"
    data-wb-config="{{ json_encode(['default' => $default, 'resetOnModalOpen' => $resetOnModalOpen]) }}"
    id="{{ $id }}"
    x-on:wire-modals:opened.window="onModalOpened($event)"
    {{ $attributes }}
>
    <ul class="nav nav-tabs" role="tablist" x-on:keydown="onTabKeydown($event)">
        @if ($normalizedItems !== [])
            @foreach ($normalizedItems as $item)
                @php
                    $tabKey = substr(md5((string) $item['value']), 0, 8);
                    $selected = (string) $item['value'] === (string) $default;
                @endphp
                <li class="nav-item" role="presentation">
                    <button
                        type="button"
                        id="{{ $id }}-tab-{{ $tabKey }}"
                        data-wb-tab="{{ $item['value'] }}"
                        @class(['nav-link', 'active' => $selected])
                        x-bind:class="tabClass($el)"
                        x-on:click="selectTab($el)"
                        role="tab"
                        aria-controls="{{ $id }}-pane-{{ $tabKey }}"
                        aria-selected="{{ $selected ? 'true' : 'false' }}"
                        x-bind:aria-selected="tabSelected($el)"
                        tabindex="{{ $selected ? '0' : '-1' }}"
                        x-bind:tabindex="tabIndex($el)"
                    >{{ $item['label'] }}</button>
                </li>
            @endforeach
        @else
            {{ $nav }}
        @endif
    </ul>
    <div class="tab-content">
        {!! $panes !!}
    </div>
</div>
