<?php

namespace Rishadblack\WireBootstrap\Tests\Fixtures;

use Livewire\Attributes\Validate;
use Livewire\Component;

/** Renders the template given by a test inside a real Livewire component. */
class NameForm extends Component
{
    public string $template = '';

    #[Validate('required')]
    public string $name = '';

    public string $plan = '';

    /** @var list<string> */
    public array $tags = [];

    public int $amount = 20;

    public function save(): void
    {
        $this->validate();
    }

    public function render(): string
    {
        return '<div>'.$this->template.'</div>';
    }
}
