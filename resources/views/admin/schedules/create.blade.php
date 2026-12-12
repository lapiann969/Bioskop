@extends('layouts.admin')

@section('content')
    <div class="container mt-4">

        @if ($errors->any())
            <div class="alert alert-danger mx-auto" style="max-width: 600px;">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card shadow-sm mx-auto" style="max-width: 600px;">
            <div class="card-header bg-primary text-white fw-bold">
                Tambah Jadwal Tayang
            </div>

            <div class="card-body">
                <form action="{{ route('admin.schedules.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Pilih Film</label>
                        <select name="film_id" id="film_id" class="form-select" required>
                            <option value="" data-duration="0">-- Pilih Film --</option>
                            @foreach ($films as $f)
                                <option value="{{ $f->id }}"
                                    data-duration="{{ $f->duration ?? 120 }}"
                                    {{ old('film_id') == $f->id ? 'selected' : '' }}>
                                    {{ $f->title }} ({{ $f->duration ?? 120 }} Menit)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Pilih Studio</label>
                        <select name="studio_id" id="studio_id" class="form-select" required>
                            <option value="">-- Pilih Studio --</option>
                            @foreach ($studios as $s)
                                <option value="{{ $s->id }}" {{ old('studio_id') == $s->id ? 'selected' : '' }}>
                                    {{ $s->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Tayang</label>
                            <input type="date" name="show_date" class="form-control"
                                value="{{ old('show_date', now()->format('Y-m-d')) }}" min="{{ now()->format('Y-m-d') }}"
                                required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Jam Tayang (WIB)</label>
                            <input type="time" name="show_time" id="show_time"
                                class="form-control @error('show_time') is-invalid @enderror"
                                value="{{ old('show_time') }}" required>
                            <small id="estimasi_selesai" class="text-muted d-block mt-1">
                                Estimasi selesai: -
                            </small>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Harga Tiket (Rp)</label>
                        <input type="number" id="price" name="price" class="form-control"
                            value="{{ old('price', 35000) }}" readonly required>
                        <small class="text-muted">
                            Harga otomatis mengikuti studio yang dipilih.
                        </small>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="{{ route('admin.schedules.index') }}" class="btn btn-secondary">
                            Batal
                        </a>

                        <button type="submit" class="btn btn-primary">
                            Simpan Jadwal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const filmSelect = document.getElementById('film_id');
            const studioSelect = document.getElementById('studio_id');
            const showTimeInput = document.getElementById('show_time');
            const priceInput = document.getElementById('price');
            const estimasiText = document.getElementById('estimasi_selesai');

            const hargaStudio = {
                'Studio 1': 35000,
                'Studio 2': 35000,
                'Studio VIP': 50000
            };

            function updateHarga() {
                if (!studioSelect.value) return;
                const namaStudio = studioSelect.options[studioSelect.selectedIndex].text.trim();
                priceInput.value = hargaStudio[namaStudio] ?? 35000;
            }

            function updateEstimasiSelesai() {
                const selectedOption = filmSelect.options[filmSelect.selectedIndex];
                const duration = parseInt(selectedOption?.dataset.duration || 0, 10);
                const startTime = showTimeInput.value;

                if (!duration || !startTime) {
                    estimasiText.textContent = 'Estimasi selesai: -';
                    return;
                }

                const [jam, menit] = startTime.split(':').map(Number);
                const totalMenit = (jam * 60) + menit + duration;
                const endJam = String(Math.floor(totalMenit / 60) % 24).padStart(2, '0');
                const endMenit = String(totalMenit % 60).padStart(2, '0');

                estimasiText.textContent = `Estimasi selesai: ${endJam}:${endMenit} WIB (${duration} menit)`;
            }

            studioSelect.addEventListener('change', updateHarga);
            filmSelect.addEventListener('change', updateEstimasiSelesai);
            showTimeInput.addEventListener('input', updateEstimasiSelesai);

            // Jalankan saat halaman dimuat (berguna saat redirect kembali karena error bentrok)
            updateHarga();
            updateEstimasiSelesai();
        });
    </script>
@endsection