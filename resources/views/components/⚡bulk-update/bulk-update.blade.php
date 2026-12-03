@php
    $normalizedLabel = filled($resourceLabel ?? null) ? trim((string) $resourceLabel) : 'data';
    $capitalizedLabel = ucfirst($normalizedLabel);
    $recordList = is_array($records ?? null) ? $records : [];
    $recordCount = count($recordList);
@endphp

<div>
    <x-modal title="Ubah Massal {{ $capitalizedLabel }}" submit="submit" :scrollable="true">
        <x-slot:body>
            <p class="mb-3">
                Anda akan memperbarui <strong>{{ $recordCount }}</strong> data {{ $normalizedLabel }} berikut:
            </p>

            <div class="d-flex mb-3 flex-wrap rounded border p-2" style="max-height: 160px; overflow-y: auto">
                @foreach ($recordList as $record)
                    <x-badge
                        :label="(string) $record"
                        icon="fa-box"
                        variant="primary"
                        class="mr-1 mb-1"
                        wire:key="bulk-update-record-{{ $loop->index }}"
                    />
                @endforeach
            </div>

            {{ $options ?? '' }}
        </x-slot:body>

        <x-slot:footer>
            <x-button type="submit" icon="fa-save" label="Simpan Perubahan" class="btn-primary" />
        </x-slot:footer>
    </x-modal>
</div>
