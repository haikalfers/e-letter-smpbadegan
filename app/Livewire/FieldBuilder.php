<?php

namespace App\Livewire;

use App\Enums\Role;
use Livewire\Attributes\Locked;
use Livewire\Component;

class FieldBuilder extends Component
{
    public array $fields = [];

    #[Locked]
    public array $ids = [];

    public function mount(array $fields): void
    {
        foreach ($fields as &$field) {
            $this->ids[] = (string) str()->uuid();
            if (is_array($field['options'] ?? null)) {
                $field['options'] = implode("\n", $field['options']);
            }
        }
        $this->fields = array_values($fields);
    }

    public function add(): void
    {
        if (count($this->fields) < 50) {
            $this->ids[] = (string) str()->uuid();
            $this->fields[] = ['key' => '', 'label' => '', 'type' => 'text', 'options' => '', 'required' => false];
        }
    }

    public function remove(int $index): void
    {
        array_splice($this->ids, $index, 1);
        array_splice($this->fields, $index, 1);
    }

    public function move(int $index, int $offset): void
    {
        $next = $index + $offset;
        if (abs($offset) === 1 && isset($this->fields[$index],$this->fields[$next])) {
            [$this->ids[$index],$this->ids[$next]] = [$this->ids[$next], $this->ids[$index]];
            [$this->fields[$index],$this->fields[$next]] = [$this->fields[$next], $this->fields[$index]];
        }
    }

    public function render()
    {
        abort_unless(auth()->user()?->role === Role::Admin, 403);

        return view('livewire.field-builder');
    }
}
