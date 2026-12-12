@extends('layouts.admin')

@section('content')
    <div class="container px-6 mx-auto grid">
        <h2 class="my-6 text-2xl font-semibold text-gray-700">
            Edit Jadwal Tayang
        </h2>

        @if ($errors->any())
            <div class="p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-lg border border-red-300" role="alert">
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="px-4 py-3 mb-8 bg-white rounded-lg shadow-md border border-gray-200">
            <form action="{{ route('admin.schedules.update', $schedule->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-4">
                    <label class="block text-sm text-gray-700 font-medium">
                        Pilih Film
                    </label>

                    <select name="film_id" id="film_id" class="w-full mt-1 border border-gray-300 rounded-lg p-2" required>
                        @foreach ($films as $film)
                            <option value="{{ $film->id }}"
                                data-duration="{{ $film->duration ?? 120 }}"
                                {{ old('film_id', $schedule->film_id) == $film->id ? 'selected' : '' }}>
                                {{ $film->title }} ({{ $film->duration ?? 120 }} Menit)
                            </option>
                        @endforeach
                    </select>
                    @error('film_id')
                        <span class="text-xs text-red-500">{{ $message }}</span>
                    @enderror
                </div>

                <div class="mb-4">
                    <label class="block text-sm text-gray-700 font-medium">
                        Pilih Studio
                    </label>

                    <select name="studio_id" id="studio_id" class="w-full mt-1 border border-gray-300 rounded-lg p-2" required>
                        @foreach ($studios as $studio)
                            <option value="{{ $studio->id }}"
                                data-name="{{ $studio->name }}"
                                {{ old('studio_id', $schedule->studio_id) == $studio->id ? 'selected' : '' }}>
                                {{ $studio->name }} (Kapasitas: {{ $studio->capacity }} Kursi)
                            </option>
                        @endforeach
                    </select>
                    @error('studio_id')
                        <span class="text-xs text-red-500">{{ $message }}</span>
                    @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm text-gray-700 font-medium">
                            Tanggal Tayang
                        </label>

                        <input type="date" name="show_date"
                            value="{{ old('show_date', $schedule->show_time->format('Y-m-d')) }}"
                            class="w-full mt-1 border border-gray-300 rounded-lg p-2" required>

                        @error('show_date')
                            <span class="text-xs text-red-500">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm text-gray-700 font-medium">
                            Jam Tayang (WIB)
                        </label>

                        <input type="time" name="show_time" id="show_time"
                            value="{{ old('show_time', $schedule->show_time->format('H:i')) }}"
                            class="w-full mt-1 border border-gray-300 rounded-lg p-2" required>

                        <small id="estimasi_selesai" class="block mt-1 text-xs text-gray-500">
                            Estimasi selesai: {{ $schedule->end_time->format('H:i') }} WIB
                        </small>

                        @error('show_time')
                            <span class="text-xs text-red-500 block mt-1">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-sm text-gray-700 font-medium">
                        Harga Tiket (Rp)
                    </label>

                    <input type="number" id="price" name="price" value="{{ old('price', $schedule->price) }}"
                        class="w-full mt-1 border border-gray-300 rounded-lg p-2" readonly required>

                    <small class="text-gray-500">
                        Harga otomatis mengikuti studio yang dipilih.
                    </small>
                </div>

                <div class="flex justify-end space-x-2">
                    <a href="{{ route('admin.schedules.index') }}"
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">
                        Batal
                    </a>

                    <button type="submit" class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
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
                const selectedStudio = studioSelect.options[studioSelect.selectedIndex];
                const namaStudio = selectedStudio?.dataset.name || '';
                priceInput.value = hargaStudio[namaStudio] ?? 35000;
            }

            function updateEstimasiSelesai() {
                const selectedFilm = filmSelect.options[filmSelect.selectedIndex];
                const duration = parseInt(selectedFilm?.dataset.duration || 0, 10);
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

            updateEstimasiSelesai();
        });
    </script>
@endsection