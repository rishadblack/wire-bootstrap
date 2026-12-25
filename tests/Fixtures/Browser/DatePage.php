<?php

namespace Rishadblack\WireBootstrap\Tests\Fixtures\Browser;

use Livewire\Component;

class DatePage extends Component
{
    public ?string $day = '2026-10-08';

    public ?string $at = '2026-10-08 14:30';

    public ?string $clock = '09:15';

    public ?string $stay = '2026-10-08 to 2026-10-12';

    public ?string $legacy = '08-Oct-2026';

    public ?string $blur = null;

    public string $min = '2026-10-01';

    /** @var array<int, string> */
    public array $blocked = [];

    public string $format = 'd-M-Y';

    public bool $shown = true;

    public function narrow(): void
    {
        $this->resetErrorBag();
        $this->min = '2026-10-15';
        $this->blocked = ['2026-10-21'];
    }

    public function widen(): void
    {
        $this->min = '2026-09-01';
        $this->blocked = [];
    }

    public function serverDate(): void
    {
        $this->day = '2026-10-20';
        $this->at = '2026-10-21T08:05:00.000000Z';
        $this->clock = '17:45:00';
        $this->stay = '08-Nov-2026 to 09-Nov-2026';
        $this->legacy = '2026-12-15';
    }

    public function outside(): void
    {
        $this->day = '2026-01-05';
    }

    public function empty(): void
    {
        $this->day = null;
    }

    public function longFormat(): void
    {
        $this->format = 'd/m/Y';
    }

    public function hide(): void
    {
        $this->shown = false;
    }

    public function check(): void
    {
        $this->addError('day', 'Pick another day.');
    }

    public function render(): string
    {
        return <<<'BLADE'
        <div>
            <button wire:click="narrow">Narrow</button>
            <button wire:click="widen">Widen</button>
            <button wire:click="serverDate">From server</button>
            <button wire:click="outside">Outside</button>
            <button wire:click="empty">Make empty</button>
            <button wire:click="longFormat">Other format</button>
            <button wire:click="hide">Hide</button>
            <button wire:click="check">Check</button>
            @if ($shown)
                <x-wb::input.date wire:model="day" id="day" label="Day" :min-date="$min" :disable-dates="$blocked" :format="$format" />
            @endif
            <x-wb::input.date wire:model="at" id="at" label="At" time min-date="2026-10-08 10:20" max-date="2026-12-31" />
            <x-wb::input.date wire:model="clock" id="clock" label="Clock" :date="false" time min-date="09:00" max-date="18:30" />
            <x-wb::input.date wire:model="stay" id="stay" label="Stay" range />
            <x-wb::input.date wire:model="legacy" id="legacy" label="Legacy" wire-format="display" />
            <x-wb::input.date wire:model.live.blur="blur" id="blur" label="Blur" />
            <output id="blurred">{{ $blur }}</output>
        </div>
        BLADE;
    }
}
