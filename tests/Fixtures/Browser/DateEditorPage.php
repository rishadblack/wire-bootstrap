<?php

namespace Rishadblack\WireBootstrap\Tests\Fixtures\Browser;

use Livewire\Component;

class DateEditorPage extends Component
{
    public ?string $day = '08-Oct-2026';

    public ?string $body = '<p>First</p>';

    public function change(): void
    {
        $this->day = '15-Dec-2026';
        $this->body = '<p>Second</p>';
    }

    public function clear(): void
    {
        $this->reset('day', 'body');
        $this->day = null;
        $this->body = null;
    }

    public function disableOneDay(): void
    {
        $this->dispatch('wire-bootstrap:date-options', model: 'day', disable: ['2026-12-28']);
    }

    public function render(): string
    {
        return <<<'BLADE'
        <div>
            <button wire:click="change">Change</button>
            <button wire:click="clear">Clear all</button>
            <button wire:click="disableOneDay">Disable one day</button>
            <x-wb::input.date wire:model="day" id="day" label="Day" />
            <x-wb::input.date wire:model="day" id="same-day" label="Same day" />
            <x-wb::input.editor wire:model="body" id="body" label="Body" />
        </div>
        BLADE;
    }
}
