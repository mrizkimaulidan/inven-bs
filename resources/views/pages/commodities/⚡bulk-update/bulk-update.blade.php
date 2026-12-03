@php
    $recordList = is_array($records ?? null) ? $records : [];
    $recordCount = count($recordList);
@endphp

<div>
    <x-modal title="Ubah Massal Barang" submit="submit" :scrollable="true">
        <x-slot:body>
            <div
                style="
                    max-height: calc(100vh - 18rem);
                    overflow-x: hidden;
                    overflow-y: auto;
                    overscroll-behavior-y: contain;
                "
            >
                <p class="mb-3">Anda akan memperbarui <strong>{{ $recordCount }}</strong> data barang berikut:</p>
                <p class="text-muted">
                    Isi kolom yang ingin diterapkan. Kolom yang dibiarkan kosong tidak akan diubah.
                </p>

                <div
                    class="d-flex mb-3 flex-wrap rounded border p-2"
                    style="max-height: 160px; overflow-x: hidden; overflow-y: auto"
                >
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

                @error('updates')
                    <div class="alert alert-danger">{{ $message }}</div>
                @enderror

                <div class="row">
                    <div class="col-12">
                        <x-select
                            icon="fa-map-marker-alt"
                            name="updates.commodity_location_id"
                            label="Ruangan"
                            wire:model="updates.commodity_location_id"
                        >
                            <option value="">Tidak diubah</option>
                            @foreach ($this->locations as $location)
                                <option value="{{ $location->id }}" wire:key="bulk-location-{{ $location->id }}">
                                    {{ $location->name }}
                                </option>
                            @endforeach
                        </x-select>
                    </div>

                    <div class="col-12">
                        <x-select
                            icon="fa-hand-holding-usd"
                            name="updates.commodity_funding_source_id"
                            label="Sumber Perolehan"
                            wire:model="updates.commodity_funding_source_id"
                        >
                            <option value="">Tidak diubah</option>
                            @foreach ($this->commodityFundingSources as $fundingSource)
                                <option
                                    value="{{ $fundingSource->id }}"
                                    wire:key="bulk-funding-source-{{ $fundingSource->id }}"
                                >
                                    {{ $fundingSource->name }}
                                </option>
                            @endforeach
                        </x-select>
                    </div>

                    <div class="col-12">
                        <x-select icon="fa-tag" name="updates.brand_id" label="Merek" wire:model="updates.brand_id">
                            <option value="">Tidak diubah</option>
                            @foreach ($this->brands as $brand)
                                <option value="{{ $brand->id }}" wire:key="bulk-brand-{{ $brand->id }}">
                                    {{ $brand->name }}
                                </option>
                            @endforeach
                        </x-select>
                    </div>

                    <div class="col-12">
                        <x-select
                            icon="fa-cubes"
                            name="updates.material_id"
                            label="Bahan"
                            wire:model="updates.material_id"
                        >
                            <option value="">Tidak diubah</option>
                            @foreach ($this->materials as $material)
                                <option value="{{ $material->id }}" wire:key="bulk-material-{{ $material->id }}">
                                    {{ $material->name }}
                                </option>
                            @endforeach
                        </x-select>
                    </div>

                    <div class="col-12">
                        <x-input
                            type="number"
                            min="1900"
                            max="{{ now()->year }}"
                            name="updates.purchase_year"
                            label="Tahun Pembelian"
                            placeholder="Tidak diubah"
                            wire:model="updates.purchase_year"
                        />
                    </div>

                    <div class="col-12">
                        <x-select
                            icon="fa-check-circle"
                            name="updates.condition"
                            label="Kondisi"
                            wire:model="updates.condition"
                        >
                            <option value="">Tidak diubah</option>
                            @foreach ($this->conditions as $value => $label)
                                <option value="{{ $value }}" wire:key="bulk-condition-{{ $value }}">
                                    {{ $label }}
                                </option>
                            @endforeach
                        </x-select>
                    </div>

                    <div class="col-12">
                        <x-input
                            type="number"
                            min="0"
                            step="1"
                            name="updates.quantity"
                            label="Jumlah"
                            placeholder="Tidak diubah"
                            wire:model="updates.quantity"
                        />
                    </div>

                    <div class="col-12">
                        <x-input
                            type="number"
                            min="0"
                            step="1"
                            name="updates.unit_price"
                            label="Harga Satuan"
                            placeholder="Tidak diubah"
                            wire:model="updates.unit_price"
                        />
                    </div>

                    <div class="col-12">
                        <x-textarea
                            name="updates.notes"
                            label="Catatan"
                            placeholder="Dibiarkan kosong jika tidak diubah"
                            wire:model="updates.notes"
                        />
                    </div>
                </div>
            </div>
        </x-slot:body>

        <x-slot:footer>
            <x-button
                type="submit"
                icon="fa-save"
                label="Simpan Perubahan"
                class="btn-primary"
                wire:loading.attr="disabled"
                wire:target="submit"
            />
        </x-slot:footer>
    </x-modal>
</div>
