<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Buat Sesi Baru</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-panel rounded-lg border border-gray-200 p-6">
                <form action="{{ route('sessions.store') }}" method="POST">
                    @csrf

                    @if($errors->any())
                        <div class="mb-4 p-4 bg-danger-50 border border-danger-200 text-danger-700 rounded-md text-sm">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Session details --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 mb-8">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal <span class="text-danger-500">*</span></label>
                            <input type="date" name="session_date" value="{{ old('session_date', now()->format('Y-m-d')) }}"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-2 focus:ring-court-500 focus:border-court-500" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Lokasi <span class="text-danger-500">*</span></label>
                            <input type="text" name="location" value="{{ old('location') }}" placeholder="GOR Badminton ABC"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-2 focus:ring-court-500 focus:border-court-500" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah Lapangan <span class="text-danger-500">*</span></label>
                            <input type="number" name="courts_count" value="{{ old('courts_count', 2) }}" min="1"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-2 focus:ring-court-500 focus:border-court-500" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Biaya Non-Member (Rp) <span class="text-danger-500">*</span></label>
                            <input type="number" name="per_visit_fee" value="{{ old('per_visit_fee', 20000) }}" min="0" step="1000"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-2 focus:ring-court-500 focus:border-court-500" required>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Catatan</label>
                            <textarea name="notes" rows="2" placeholder="Catatan tambahan..."
                                class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-2 focus:ring-court-500 focus:border-court-500">{{ old('notes') }}</textarea>
                        </div>
                    </div>

                    {{-- Player registration --}}
                    <div class="border-t border-gray-100 pt-6">
                        <div class="flex items-center justify-between mb-1">
                            <h3 class="text-base font-semibold text-gray-800">Daftarkan Pemain</h3>
                            <span class="text-xs text-gray-400">Pemain belum tentu datang — nanti bisa ditandai di halaman sesi</span>
                        </div>
                        <p class="text-sm text-gray-500 mb-4">Pilih semua pemain yang mungkin hadir. Status kedatangan bisa diubah saat sesi berlangsung.</p>

                        @php
                            $members    = $players->where('is_member', true);
                            $nonMembers = $players->where('is_member', false);
                        @endphp

                        {{-- Members --}}
                        @if($members->count())
                        <div class="mb-5">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-sm font-medium text-court-700">Member ({{ $members->count() }})</span>
                                <button type="button" onclick="toggleAll('member')" class="text-xs text-court-500 hover:text-court-700">Pilih Semua</button>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2">
                                @foreach($members as $p)
                                <label class="member-label flex items-center gap-2 p-2.5 rounded-md border border-gray-200 cursor-pointer hover:border-court-400 hover:bg-court-50 transition-colors has-[:checked]:border-court-500 has-[:checked]:bg-court-50">
                                    <input type="checkbox" name="player_ids[]" value="{{ $p->id }}" class="member-cb rounded text-court-600"
                                        {{ in_array($p->id, old('player_ids', [])) ? 'checked' : '' }}>
                                    <div class="min-w-0">
                                        <div class="text-xs font-medium text-gray-800 truncate">{{ $p->name }}</div>
                                        <div class="flex items-center gap-1 mt-0.5">
                                            <x-grade :grade="$p->grade" />
                                        </div>
                                    </div>
                                </label>
                                @endforeach
                            </div>
                        </div>
                        @endif

                        {{-- Non-members --}}
                        @if($nonMembers->count())
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-sm font-medium text-warn-700">Non-Member ({{ $nonMembers->count() }})</span>
                                <button type="button" onclick="toggleAll('nonmember')" class="text-xs text-warn-500 hover:text-warn-700">Pilih Semua</button>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2">
                                @foreach($nonMembers as $p)
                                <label class="nonmember-label flex items-center gap-2 p-2.5 rounded-md border border-gray-200 cursor-pointer hover:border-warn-400 hover:bg-warn-50 transition-colors has-[:checked]:border-warn-500 has-[:checked]:bg-warn-50">
                                    <input type="checkbox" name="player_ids[]" value="{{ $p->id }}" class="nonmember-cb rounded text-warn-500"
                                        {{ in_array($p->id, old('player_ids', [])) ? 'checked' : '' }}>
                                    <div class="min-w-0">
                                        <div class="text-xs font-medium text-gray-800 truncate">{{ $p->name }}</div>
                                        <div class="flex items-center gap-1 mt-0.5">
                                            <x-grade :grade="$p->grade" />
                                        </div>
                                    </div>
                                </label>
                                @endforeach
                            </div>
                        </div>
                        @endif

                        @if(!$players->count())
                            <p class="text-sm text-gray-500 text-center py-8 border border-dashed border-gray-200 rounded-md">
                                Belum ada pemain aktif. <a href="{{ route('players.create') }}" class="text-court-600 hover:underline">Tambah pemain dulu</a>.
                            </p>
                        @endif
                    </div>

                    <div class="mt-6 flex justify-end gap-3 border-t border-gray-100 pt-5">
                        <a href="{{ route('sessions.index') }}" class="px-4 py-2 border border-gray-300 rounded-md text-sm text-gray-700 hover:bg-gray-50">Batal</a>
                        <button type="submit" class="px-5 py-2 bg-court-600 text-black rounded-md text-sm font-medium hover:bg-court-700">Buat Sesi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<script>
function toggleAll(type) {
    const cbs = document.querySelectorAll('.' + type + '-cb');
    const allChecked = Array.from(cbs).every(c => c.checked);
    cbs.forEach(c => c.checked = !allChecked);
}
</script>
</x-app-layout>
