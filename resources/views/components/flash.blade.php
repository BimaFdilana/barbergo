@foreach (['good' => 'sukses', 'critical' => 'gagal', 'info' => 'info', 'warning' => 'peringatan'] as $variant => $key)
    @if (session($key))
        <x-alert :variant="$variant" class="mb-4">{{ session($key) }}</x-alert>
    @endif
@endforeach
