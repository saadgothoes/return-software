@props(['scan'])

@if ($scan->type === \App\Enums\ScanType::Dispatch)
    <x-badge tone="blue">Dispatch</x-badge>
@elseif ($scan->return_condition === \App\Enums\ReturnCondition::Damaged)
    <x-badge tone="red">Return · Damaged</x-badge>
@else
    <x-badge tone="green">Return · Theek hai</x-badge>
@endif
