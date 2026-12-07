@props(['name', 'tone' => null])

@if ($tone)
    <span aria-hidden="true" class="interface-icon-tile" data-tone="{{ $tone }}">
        <span class="interface-icon" data-icon="{{ $name }}"></span>
    </span>
@else
    <span aria-hidden="true" class="interface-icon" data-icon="{{ $name }}"></span>
@endif
