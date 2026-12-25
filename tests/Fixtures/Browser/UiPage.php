<?php

namespace Rishadblack\WireBootstrap\Tests\Fixtures\Browser;

use Livewire\Component;

/** Every interactive component that needs no library, plus a date and an editor field. */
class UiPage extends Component
{
    public string $secret = 'hunter2';

    public string $code = '';

    public string $pin = '';

    public ?string $day = '2026-10-08';

    public ?string $body = '<p>First</p>';

    public int $clicks = 0;

    public function bump(): void
    {
        $this->clicks++;
    }

    public function render(): string
    {
        return <<<'BLADE'
        <div>
            <button wire:click="bump">Bump</button> <output id="clicks">{{ $clicks }}</output>
            <x-wb::theme-toggle id="theme" with-auto />
            <x-wb::thumb id="broken" src="/missing.png" name="Ann Lee" />
            @foreach ([1, 2] as $number)
                <div id="tabs-{{ $number }}">
                    <x-wb::tabs :items="['info' => 'Info', 'it\'s' => 'Quote', 'last' => 'Last']">
                        <x-wb::tab key="info" active>Info pane</x-wb::tab>
                        <x-wb::tab key="it's">Quote pane</x-wb::tab>
                        <x-wb::tab key="last">Last pane</x-wb::tab>
                    </x-wb::tabs>
                </div>
            @endforeach
            <x-wb::input.password wire:model="secret" id="secret" label="Secret" />
            <x-wb::input.code wire:model="code" id="code" label="Code" groups="2" length="3" />
            <x-wb::pin-pad wire:model="pin" id="pin" label="Pin" :auto-submit="false" />
            <x-wb::input.date wire:model="day" id="day" label="Day" />
            <x-wb::input.editor wire:model="body" id="body" label="Body" />
        </div>
        BLADE;
    }
}
