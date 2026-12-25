<?php

namespace Rishadblack\WireBootstrap\Tests\Fixtures\Browser;

use Livewire\Component;

class EditorPage extends Component
{
    public ?string $body = '<p>First</p>';

    public ?string $media = '';

    public bool $locked = false;

    public function lock(): void
    {
        $this->locked = ! $this->locked;
    }

    public function change(): void
    {
        $this->body = '<p>Second</p>';
    }

    public function render(): string
    {
        return <<<'BLADE'
        <div>
            <button wire:click="lock">Lock</button>
            <button wire:click="change">Change</button>
            <div id="plain"><x-wb::input.editor wire:model="body" label="Body" toolbar="document" :read-only="$locked" /></div>
            <div id="media"><x-wb::input.editor wire:model="media" label="Media" :toolbar="[['bold', 'image']]" formats="video" /></div>
        </div>
        BLADE;
    }
}
