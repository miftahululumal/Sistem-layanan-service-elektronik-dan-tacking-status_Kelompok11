@props(['status'])
<span class="badge badge-{{ $status->color() }}">{{ $status->label() }}</span>
