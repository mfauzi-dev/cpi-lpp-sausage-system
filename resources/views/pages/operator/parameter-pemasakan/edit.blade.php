@extends('layouts.master')

@section('title', 'Edit Parameter Pemasakan')

@section('content')
    <div class="page-section">
        <div class="section-header">
            <h1>Edit Parameter Pemasakan</h1>
            <div class="section-header-breadcrumb">
                <div class="breadcrumb-item">
                    <a href="{{ route('operator.parameter-pemasakan.index') }}">Parameter Pemasakan</a>
                </div>
                <div class="breadcrumb-item active">Edit</div>
            </div>
        </div>

        <div class="section-body">
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Terjadi kesalahan.</strong>
                    <ul class="mb-0 mt-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            <form action="{{ route('operator.parameter-pemasakan.update', $parameterPemasakan->id) }}" method="POST"
                id="parameterPemasakanForm">
                @csrf
                @method('PUT')

                <div class="card mb-4">
                    <div class="card-header">
                        <h4><span class="step-badge">1</span> Informasi Produksi</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="tanggal">Tanggal Produksi <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal" id="tanggal" class="form-control"
                                    value="{{ old('tanggal', $parameterPemasakan->productionBatch?->tanggal ? \Carbon\Carbon::parse($parameterPemasakan->productionBatch->tanggal)->format('Y-m-d') : '') }}"
                                    required>
                            </div>
                            <div class="col-md-8 mb-3">
                                <label for="production_batch_id">Production Batch <span class="text-danger">*</span></label>
                                <select name="production_batch_id" id="production_batch_id"
                                    class="form-control select2 @error('production_batch_id') is-invalid @enderror" required
                                    disabled>
                                    <option value="">Pilih tanggal terlebih dahulu</option>
                                </select>
                                @error('production_batch_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="info-box">
                                    <div class="info-label">Product</div>
                                    <div class="info-value" id="batch_product">
                                        {{ $parameterPemasakan->productionBatch?->product?->name ?? '-' }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-box">
                                    <div class="info-label">Kode Batch</div>
                                    <div class="info-value" id="batch_code">
                                        {{ $parameterPemasakan->productionBatch?->kode_batch ?? '-' }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-box">
                                    <div class="info-label">Shift</div>
                                    <div class="info-value" id="batch_shift">
                                        {{ $parameterPemasakan->productionBatch?->shift ?? '-' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card card-accent mb-4">
                    <div class="card-header">
                        <h4><span class="step-badge">2</span> Penggunaan Mesin dan Suhu Produk</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="penggunaan_mesin">Nama Mesin</label>
                                <select name="penggunaan_mesin" id="penggunaan_mesin"
                                    class="form-control select2 @error('penggunaan_mesin') is-invalid @enderror">
                                    <option value="">Pilih nama mesin</option>
                                    @php
                                        $mesinList = [
                                            'SMOKE HOUSE VEMAG',
                                            'SMOKE HOUSE BASTRA 1',
                                            'SMOKE HOUSE BASTRA 2',
                                            'SMOKE HOUSE FESSMAN',
                                            'STEAMER',
                                        ];
                                    @endphp
                                    @foreach ($mesinList as $mesin)
                                        <option value="{{ $mesin }}"
                                            {{ old('penggunaan_mesin', $parameterPemasakan->penggunaan_mesin) == $mesin ? 'selected' : '' }}>
                                            {{ $mesin }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('penggunaan_mesin')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="suhu_produk_matang">Suhu Produk Matang</label>
                                <input type="number" step="0.01" min="0" name="suhu_produk_matang"
                                    id="suhu_produk_matang"
                                    class="form-control @error('suhu_produk_matang') is-invalid @enderror"
                                    value="{{ old('suhu_produk_matang', $parameterPemasakan->suhu_produk_matang) }}"
                                    placeholder="Masukkan speed machine">
                                @error('suhu_produk_matang')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="note">Catatan</label>
                                <textarea name="note" id="note" rows="3" class="form-control @error('note') is-invalid @enderror"
                                    placeholder="Masukkan catatan tambahan (opsional)">{{ old('note', $parameterPemasakan->note) }}</textarea>
                                @error('note')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card card-accent mb-4">
                    <div class="card-header">
                        <h4><span class="step-badge">3</span> Parameter Proses Pemasakan</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-wide mb-0">
                                <thead>
                                    <tr class="text-center">
                                        <th width="60">No</th>
                                        <th>Tahap</th>
                                        <th width="180">Suhu (°C)</th>
                                        <th width="180">RH (%)</th>
                                        <th width="180">Waktu (Menit)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $tahapan = [
                                            [
                                                'label' => 'Drying 1',
                                                'suhu' => 'drying_1_suhu',
                                                'rh' => 'drying_1_rh',
                                                'waktu' => 'drying_1_waktu',
                                            ],
                                            [
                                                'label' => 'Drying 2',
                                                'suhu' => 'drying_2_suhu',
                                                'rh' => 'drying_2_rh',
                                                'waktu' => 'drying_2_waktu',
                                            ],
                                            [
                                                'label' => 'Drying 3',
                                                'suhu' => 'drying_3_suhu',
                                                'rh' => 'drying_3_rh',
                                                'waktu' => 'drying_3_waktu',
                                            ],
                                            [
                                                'label' => 'Cooking',
                                                'suhu' => 'cooking_suhu',
                                                'rh' => 'cooking_rh',
                                                'waktu' => 'cooking_waktu',
                                            ],
                                            [
                                                'label' => 'Smoke',
                                                'suhu' => 'smoke_suhu',
                                                'rh' => 'smoke_rh',
                                                'waktu' => 'smoke_waktu',
                                            ],
                                            [
                                                'label' => 'Drying 4',
                                                'suhu' => 'drying_4_suhu',
                                                'rh' => 'drying_4_rh',
                                                'waktu' => 'drying_4_waktu',
                                            ],
                                        ];
                                    @endphp
                                    @foreach ($tahapan as $i => $tahap)
                                        <tr>
                                            <td class="text-center">{{ $i + 1 }}</td>
                                            <td>{{ $tahap['label'] }}</td>
                                            <td>
                                                <input type="number" name="{{ $tahap['suhu'] }}"
                                                    class="form-control @error($tahap['suhu']) is-invalid @enderror"
                                                    step="0.01"
                                                    value="{{ old($tahap['suhu'], $parameterPemasakan->{$tahap['suhu']}) }}">
                                                @error($tahap['suhu'])
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </td>
                                            <td>
                                                <input type="number" name="{{ $tahap['rh'] }}"
                                                    class="form-control @error($tahap['rh']) is-invalid @enderror"
                                                    step="0.01"
                                                    value="{{ old($tahap['rh'], $parameterPemasakan->{$tahap['rh']}) }}">
                                                @error($tahap['rh'])
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </td>
                                            <td>
                                                <input type="number" name="{{ $tahap['waktu'] }}"
                                                    class="form-control @error($tahap['waktu']) is-invalid @enderror"
                                                    step="0.01"
                                                    value="{{ old($tahap['waktu'], $parameterPemasakan->{$tahap['waktu']}) }}">
                                                @error($tahap['waktu'])
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center flex-wrap mt-4 mb-4">
                    <a href="{{ route('operator.parameter-pemasakan.index') }}" class="btn btn-ghost mb-2">
                        <i class="fas fa-arrow-left mr-1"></i>Kembali
                    </a>
                    <button type="submit" class="btn btn-primary mb-2">
                        <i class="fas fa-save mr-1"></i>Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            $('.select2').select2({
                width: '100%',
                placeholder: 'Pilih opsi',
                allowClear: true
            });

            const tanggalInput = $('#tanggal');
            const batchSelect = $('#production_batch_id');
            const oldTanggal = @json(old('tanggal'));
            const oldBatchId = @json(old('production_batch_id', $parameterPemasakan->production_batch_id));

            function resetInformasiProduksi() {
                $('#batch_product').text('-');
                $('#batch_code').text('-');
                $('#batch_shift').text('-');
            }

            function loadProductionBatches(date, selectedBatchId = '') {
                batchSelect.empty().append('<option value="">Memuat production batch...</option>');
                batchSelect.prop('disabled', true).trigger('change');
                resetInformasiProduksi();

                if (!date) {
                    batchSelect.empty().append('<option value="">Pilih tanggal terlebih dahulu</option>');
                    batchSelect.prop('disabled', true).trigger('change');
                    return;
                }

                $.ajax({
                    url: `{{ route('operator.production-batch.by-date', ':date') }}`.replace(':date',
                        date),
                    type: 'GET',
                    dataType: 'json',
                    success: function(response) {
                        batchSelect.empty().append('<option value="">Pilih production batch</option>');

                        if (!Array.isArray(response) || response.length === 0) {
                            batchSelect.empty().append(
                                '<option value="">Tidak ada production batch pada tanggal ini</option>'
                            );
                            batchSelect.prop('disabled', true).trigger('change');
                            return;
                        }

                        response.forEach(function(batch) {
                            const productName = batch.product ? batch.product.name : '-';
                            const kodeBatch = batch.kode_batch ?? '-';
                            const shift = batch.shift ?? '-';
                            const option = new Option(kodeBatch + ' - ' + productName, batch
                                .id);

                            $(option).attr('data-product', productName);
                            $(option).attr('data-kode-batch', kodeBatch);
                            $(option).attr('data-shift', shift);
                            batchSelect.append(option);
                        });

                        batchSelect.prop('disabled', false).trigger('change');

                        if (selectedBatchId) {
                            batchSelect.val(String(selectedBatchId)).trigger('change');
                        }
                    },
                    error: function(xhr) {
                        batchSelect.empty().append(
                            '<option value="">Gagal memuat production batch</option>');
                        batchSelect.prop('disabled', true).trigger('change');
                        resetInformasiProduksi();
                        console.error('Gagal mengambil production batch:', xhr.responseText);
                    }
                });
            }

            batchSelect.on('change', function() {
                const selectedOption = $(this).find('option:selected');

                if (!selectedOption.val()) {
                    resetInformasiProduksi();
                    return;
                }

                $('#batch_product').text(selectedOption.attr('data-product') || '-');
                $('#batch_code').text(selectedOption.attr('data-kode-batch') || '-');
                $('#batch_shift').text(selectedOption.attr('data-shift') || '-');
            });

            tanggalInput.on('change', function() {
                loadProductionBatches($(this).val());
            });

            const initialDate = oldTanggal || tanggalInput.val();

            if (initialDate) {
                tanggalInput.val(initialDate);
                loadProductionBatches(initialDate, oldBatchId);
            }
        });
    </script>
@endpush
