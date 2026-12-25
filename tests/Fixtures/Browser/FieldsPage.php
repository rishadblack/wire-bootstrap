<?php

namespace Rishadblack\WireBootstrap\Tests\Fixtures\Browser;

use Livewire\Component;

/** Fields whose state Livewire has to keep across re-renders, and every way an error is announced. */
class FieldsPage extends Component
{
    public string $plan = 'b';

    /** @var array<int, string> */
    public array $tags = ['y'];

    public int $volume = 80;

    public bool $shorter = false;

    public ?string $name = null;

    public ?string $day = null;

    public ?string $body = null;

    public ?string $secret = null;

    public ?string $upload = null;

    public function shrink(): void
    {
        $this->shorter = true;
        $this->volume = 20;
    }

    public function save(): void
    {
        usleep(600_000);

        $this->validate(['name' => 'required', 'day' => 'required', 'body' => 'required', 'secret' => 'required']);
    }

    public function render(): string
    {
        return <<<'BLADE'
        <div>
            <button wire:click="shrink">Shrink</button>
            <x-wb::input.radio wire:model="plan" id="plan" label="Plan" :options="$shorter ? ['b' => 'B', 'c' => 'C'] : ['a' => 'A', 'b' => 'B', 'c' => 'C']" />
            <x-wb::input.checkbox-group wire:model="tags" id="tags" label="Tags" :options="$shorter ? ['y' => 'Y', 'z' => 'Z'] : ['x' => 'X', 'y' => 'Y', 'z' => 'Z']" />
            <x-wb::input.range wire:model="volume" id="volume" label="Volume" min="0" max="100" show-value />
            <x-wb::input.file wire:model="upload" id="upload" label="Upload" />
            <form wire:submit="save">
                <x-wb::input.text wire:model="name" id="name" label="Name" help="Your full name" />
                <x-wb::input.date wire:model="day" id="day" label="Day" help="Any day" />
                <x-wb::input.editor wire:model="body" id="body" label="Body" help="Some text" />
                <x-wb::input.password wire:model="secret" id="secret" label="Secret" />
                <x-wb::button type="submit" id="save">Save</x-wb::button>
            </form>
        </div>
        BLADE;
    }
}
