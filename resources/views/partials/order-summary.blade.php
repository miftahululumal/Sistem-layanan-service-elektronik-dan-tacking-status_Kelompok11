<div class="glass p-5">
    <h3 class="font-semibold mb-3 flex items-center gap-2"><x-icon name="laptop" class="w-5 h-5 text-brand2" />Perangkat &amp; Keluhan</h3>
    <dl class="kv">
        <dt>Perangkat</dt><dd>{{ $order->device->full_name }} <span class="text-muted">({{ $order->device->category->name }})</span></dd>
        <dt>No. Seri</dt><dd>{{ $order->device->serial_number ?: '-' }}</dd>
        <dt>Layanan</dt><dd>{{ $order->serviceType->name }}</dd>
        <dt>Channel</dt><dd>{{ $order->channel->label() }}</dd>
        <dt>Keluhan</dt><dd class="whitespace-pre-line">{{ $order->complaint }}</dd>
        <dt>Dibuat</dt><dd>{{ $order->created_at->translatedFormat('d M Y H:i') }}</dd>
        @if ($order->received_at)<dt>Unit diterima</dt><dd>{{ $order->received_at->translatedFormat('d M Y H:i') }}</dd>@endif
        @if ($order->completed_at)<dt>Selesai</dt><dd>{{ $order->completed_at->translatedFormat('d M Y H:i') }}</dd>@endif
        @if ($order->picked_up_at)<dt>Diambil</dt><dd>{{ $order->picked_up_at->translatedFormat('d M Y H:i') }}</dd>@endif
    </dl>
</div>
