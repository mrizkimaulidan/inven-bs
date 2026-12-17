@php
    $fundingSourcePaginator = $this->commodityFundingSources;
    $modalId = $modalParams['id'] ?? null;
    $hasModalId = filled($modalId);
    $selectedRecords = $this->selectedRecords;
    $selectedNames = $selectedRecords->pluck('name')->all();
    $selectedKeys = implode('-', $selectedRecords->modelKeys());
    $canImport = Illuminate\Support\Facades\Gate::allows('impor perolehan');
    $canExport = Illuminate\Support\Facades\Gate::allows('ekspor perolehan');
    $canDelete = Illuminate\Support\Facades\Gate::allows('hapus perolehan');
    $canPrint = Illuminate\Support\Facades\Gate::allows('print perolehan');
    $canCreate = Illuminate\Support\Facades\Gate::allows('tambah perolehan');
    $canViewDetails = Illuminate\Support\Facades\Gate::allows('detail perolehan');
    $canUpdate = Illuminate\Support\Facades\Gate::allows('ubah perolehan');
@endphp

<div>
    @if ($activeModal === 'import')
        @teleport('body')
            <livewire:pages::commodity-funding-sources.import wire:key="modal-import" />
        @endteleport
    @endif

    @if ($activeModal === 'export')
        @teleport('body')
            <livewire:pages::commodity-funding-sources.export wire:key="modal-export" />
        @endteleport
    @endif

    @if ($activeModal === 'create')
        @teleport('body')
            <livewire:pages::commodity-funding-sources.create wire:key="modal-create" />
        @endteleport
    @endif

    @if ($activeModal === 'show' && $hasModalId)
        @teleport('body')
            <livewire:pages::commodity-funding-sources.show
                :commodityFundingSourceId="$modalId"
                wire:key="modal-show-{{ $modalId }}"
            />
        @endteleport
    @endif

    @if ($activeModal === 'edit' && $hasModalId)
        @teleport('body')
            <livewire:pages::commodity-funding-sources.edit
                :commodityFundingSourceId="$modalId"
                wire:key="modal-edit-{{ $modalId }}"
            />
        @endteleport
    @endif

    @if ($activeModal === 'bulk-destroy')
        @teleport('body')
            <livewire:bulk-destroy
                resource-label="perolehan"
                :records="$selectedNames"
                wire:key="modal-bulk-destroy-{{ $selectedKeys !== '' ? $selectedKeys : 'empty' }}"
            />
        @endteleport
    @endif

    <x-page :searchable="true">
        <x-slot:toolbar>
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div class="d-flex flex-wrap">
                    @if ($canImport)
                        <x-button
                            wire:click="$dispatch('showModal', {modalName: 'import'})"
                            icon="fa-file-import"
                            label="Impor"
                            variant="success"
                            class="mr-2 mb-2"
                        />
                    @endif

                    @if ($canExport)
                        <x-button
                            wire:click="$dispatch('showModal', {modalName: 'export'})"
                            icon="fa-file-export"
                            label="Ekspor"
                            variant="primary"
                            class="mr-2 mb-2"
                        />
                    @endif

                    @if ($canDelete)
                        <x-button
                            wire:click="$dispatch('showBulkDeleteConfirmationModal')"
                            icon="fa-trash-alt"
                            label="Hapus Terpilih"
                            class="mr-2 mb-2"
                            variant="danger"
                            :disabled="empty($selected)"
                        />
                    @endif

                    @if ($canPrint)
                        <a
                            href="{{ route('perolehan.pdf') }}"
                            class="btn btn-secondary text-dark mr-2 mb-2"
                            title="Cetak"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <i class="fas fa-print" aria-hidden="true"></i>
                            Cetak
                        </a>
                    @endif

                    <x-button
                        wire:click="$refresh"
                        icon="fa-sync-alt"
                        label="Muat Ulang"
                        variant="light"
                        class="mb-2"
                        wire:loading.attr="disabled"
                        wire:target="$refresh"
                        data-toggle="tooltip"
                        title="Muat Ulang"
                    />
                </div>

                @if ($canCreate)
                    <x-button
                        wire:click="$dispatch('showModal', {modalName: 'create'})"
                        icon="fa-plus-circle"
                        label="Tambah Data"
                        variant="primary"
                        class="mb-2 ml-auto"
                    />
                @endif
            </div>
        </x-slot:toolbar>

        <x-table :targets="[]" :paginator="$fundingSourcePaginator">
            <x-slot:thead>
                <tr>
                    <th scope="col" class="text-center" style="width: 40px">
                        <div class="custom-control custom-checkbox">
                            <input
                                type="checkbox"
                                class="custom-control-input"
                                id="checkbox-all"
                                wire:model.live.debounce.200ms="selectAll"
                            />
                            <label for="checkbox-all" class="custom-control-label" aria-hidden="true"></label>
                        </div>
                    </th>
                    <th scope="col">Nama Perolehan</th>
                    <th scope="col">Deskripsi</th>
                    <th scope="col" class="text-center">Aksi</th>
                </tr>
            </x-slot:thead>

            <x-slot:tbody>
                @forelse ($fundingSourcePaginator as $commodityFundingSource)
                    @php
                        $commoditiesCount = (int) ($commodityFundingSource->commodities_count ?? 0);
                        $goodCount = (int) ($commodityFundingSource->good_conditions_count ?? 0);
                        $poorCount = (int) ($commodityFundingSource->poor_conditions_count ?? 0);
                        $damagedCount = (int) ($commodityFundingSource->heavily_damaged_conditions_count ?? 0);
                        $description = filled($commodityFundingSource->description)
                            ? $commodityFundingSource->description
                            : '-';
                    @endphp

                    <tr wire:key="commodity-funding-source-{{ $commodityFundingSource->id }}">
                        <td class="text-center align-middle">
                            <div class="custom-control custom-checkbox">
                                <input
                                    type="checkbox"
                                    class="custom-control-input"
                                    id="checkbox-{{ $commodityFundingSource->id }}"
                                    wire:model.live.debounce.200ms="selected"
                                    value="{{ $commodityFundingSource->id }}"
                                />
                                <label
                                    for="checkbox-{{ $commodityFundingSource->id }}"
                                    class="custom-control-label"
                                    aria-hidden="true"
                                ></label>
                            </div>
                        </td>

                        <td class="py-3 align-middle">
                            <div class="font-weight-bold mb-2">{{ $commodityFundingSource->name ?? '-' }}</div>

                            <div class="d-flex align-items-center flex-wrap">
                                <span class="badge badge-primary mr-1 mb-1">
                                    <i class="fas fa-boxes-alt mr-1" aria-hidden="true"></i>{{ $commoditiesCount }}
                                </span>
                                <span class="badge badge-success text-dark mr-1 mb-1">
                                    <i class="fas fa-check-circle mr-1" aria-hidden="true"></i>{{ $goodCount }}
                                </span>
                                <span class="badge badge-warning text-dark mr-1 mb-1">
                                    <i class="fas fa-exclamation-circle mr-1" aria-hidden="true"></i>{{ $poorCount }}
                                </span>
                                <span class="badge badge-danger mb-1">
                                    <i class="fas fa-circle-xmark mr-1" aria-hidden="true"></i>{{ $damagedCount }}
                                </span>
                            </div>
                        </td>

                        <td class="py-3 align-middle">
                            <span class="text-muted">{{ $description }}</span>
                        </td>

                        <td class="text-center align-middle">
                            <div class="btn-group table-action-group" role="group" aria-label="Aksi perolehan">
                                @if ($canViewDetails)
                                    <button
                                        type="button"
                                        class="btn btn-info btn-icon btn-sm"
                                        wire:click="$dispatch('showModal', {modalName: 'show', params: {id: {{ $commodityFundingSource->id }}}})"
                                        aria-label="Detail perolehan"
                                        data-toggle="tooltip"
                                        data-placement="top"
                                        title="Detail"
                                    >
                                        <i class="fas fa-search" aria-hidden="true"></i>
                                    </button>
                                @endif

                                @if ($canUpdate)
                                    <button
                                        type="button"
                                        class="btn btn-success btn-icon btn-sm"
                                        wire:click="$dispatch('showModal', {modalName: 'edit', params: {id: {{ $commodityFundingSource->id }}}})"
                                        aria-label="Ubah perolehan"
                                        data-toggle="tooltip"
                                        data-placement="top"
                                        title="Ubah"
                                    >
                                        <i class="fas fa-edit" aria-hidden="true"></i>
                                    </button>
                                @endif

                                @if ($canDelete)
                                    <button
                                        type="button"
                                        class="btn btn-danger btn-icon btn-sm"
                                        wire:click="destroy({{ $commodityFundingSource->id }})"
                                        wire:confirm="Yakin ingin menghapus perolehan '{{ $commodityFundingSource->name }}'?"
                                        wire:loading.attr="disabled"
                                        wire:target="destroy({{ $commodityFundingSource->id }})"
                                        aria-label="Hapus perolehan"
                                        data-toggle="tooltip"
                                        data-placement="top"
                                        title="Hapus"
                                    >
                                        <i class="fas fa-trash" aria-hidden="true"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <x-empty-state :search="$this->search" colspan="4" />
                    </tr>
                @endforelse
            </x-slot:tbody>
        </x-table>
    </x-page>
</div>
