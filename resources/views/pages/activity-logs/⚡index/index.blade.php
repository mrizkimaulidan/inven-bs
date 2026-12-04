@php
    $logs = $this->activityLogs;
    $showDetailModal = $activeModal === 'show' && filled($modalParams['id'] ?? null);
    $detailLogId = $modalParams['id'] ?? null;
    $canViewDetails = Illuminate\Support\Facades\Gate::allows('detail log aktivitas');
@endphp

<div>
    @if ($showDetailModal)
        @teleport('body')
            <livewire:pages::activity-logs.show :auditLogId="$detailLogId" wire:key="modal-show-{{ $detailLogId }}" />
        @endteleport
    @endif

    <x-page :searchable="true">
        <x-slot:toolbar>
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div class="d-flex flex-wrap">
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
            </div>
        </x-slot:toolbar>

        <x-filter-accordion id="filter-accordion" title="Filter Data" :active-filters-count="$this->activeFiltersCount">
            <div class="row">
                <div class="col-6 mb-3">
                    <x-select name="filters.causer" label="Pengguna" icon="fa-user" wire:model.live="filters.causer">
                        <option value="">Semua Pengguna</option>
                        @foreach ($this->users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </x-select>
                </div>

                <div class="col-6 mb-3">
                    <x-select
                        name="filters.ip_address"
                        label="Alamat IP"
                        icon="fa-network-wired"
                        wire:model.live="filters.ip_address"
                    >
                        <option value="">Semua Alamat IP</option>
                        @foreach ($this->ipAddresses as $ipAddress)
                            <option value="{{ $ipAddress }}">{{ $ipAddress }}</option>
                        @endforeach
                    </x-select>
                </div>
            </div>

            <div class="row">
                <div class="col-12 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="font-weight-bold mb-0">
                            <i class="fas fa-calendar mr-1" aria-hidden="true"></i>
                            Range Tanggal
                        </label>
                    </div>

                    <div class="input-group">
                        <input
                            type="date"
                            class="form-control"
                            aria-label="Tanggal mulai"
                            @if (! empty($filters['end_date'])) max="{{ $filters['end_date'] }}" @endif
                            wire:model.live.debounce.500ms="filters.start_date"
                        />
                        <div class="input-group-prepend">
                            <span class="input-group-text">sampai</span>
                        </div>
                        <input
                            type="date"
                            class="form-control"
                            aria-label="Tanggal akhir"
                            @if (! empty($filters['start_date'])) min="{{ $filters['start_date'] }}" @endif
                            wire:model.live.debounce.500ms="filters.end_date"
                        />
                    </div>
                </div>
            </div>
        </x-filter-accordion>

        <x-table :targets="[]" :paginator="$logs">
            <x-slot:thead>
                <tr>
                    <th scope="col" style="width: 180px">Waktu</th>
                    <th scope="col">Pengguna</th>
                    <th scope="col">Aktivitas</th>
                    <th scope="col">IP Address</th>
                    <th scope="col" class="text-center" style="width: 80px">Aksi</th>
                </tr>
            </x-slot:thead>

            <x-slot:tbody>
                @forelse ($logs as $log)
                    @php
                        $eventLabel = ucfirst((string) ($log->event ?? $log->action ?? 'Aktivitas'));
                        $causerName = $log->causer?->name ?? 'Sistem';
                        $causerEmail = $log->causer?->email;
                        $formattedDate = $log->created_at?->translatedFormat('d M Y') ?? '-';
                        $formattedTime = $log->created_at?->format('H:i:s') ?? '-';
                    @endphp

                    <tr wire:key="audit-log-{{ $log->id }}">
                        <td class="align-middle text-nowrap">
                            <div>{{ $formattedDate }}</div>
                            <small class="text-muted">{{ $formattedTime }}</small>
                        </td>

                        <td class="align-middle">
                            <div class="font-weight-bold">{{ $causerName }}</div>
                            @if (filled($causerEmail))
                                <small class="text-muted">{{ $causerEmail }}</small>
                            @endif
                        </td>

                        <td class="py-3 align-middle">
                            <div class="mb-1">
                                <span class="badge badge-info">{{ $eventLabel }}</span>
                            </div>
                            <div class="text-dark">{{ $log->description ?? '-' }}</div>
                        </td>

                        <td class="align-middle text-nowrap">
                            <code>{{ $log->ip_address ?? '-' }}</code>
                        </td>

                        <td class="text-center align-middle">
                            <div class="btn-group table-action-group" role="group" aria-label="Aksi log aktivitas">
                                @if ($canViewDetails)
                                    <button
                                        type="button"
                                        class="btn btn-info btn-icon btn-sm"
                                        wire:click="$dispatch('showModal', {modalName: 'show', params: {id: {{ $log->id }}}})"
                                        aria-label="Detail log aktivitas"
                                        data-toggle="tooltip"
                                        data-placement="top"
                                        title="Detail"
                                    >
                                        <i class="fas fa-search" aria-hidden="true"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <x-empty-state :search="$this->search" colspan="5" />
                    </tr>
                @endforelse
            </x-slot:tbody>
        </x-table>
    </x-page>
</div>
