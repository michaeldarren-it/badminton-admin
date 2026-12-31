<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Input Skor Pertandingan') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-panel border border-gray-200 rounded-lg overflow-hidden">
                <div class="p-5 sm:p-6">
                    <form action="{{ route('matches.update', $match) }}" method="POST">
                        @csrf
                        @method('PUT')

                        @if ($errors->any())
                            <div class="mb-6 p-4 bg-danger-50 border border-danger-200 text-danger-800 rounded-md">
                                <ul class="list-disc list-inside">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <x-court :match="$match" class="mb-6" />

                        <!-- Score Input -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label for="team1_score" class="block text-sm font-medium text-gray-700">
                                    Skor tim mint <span class="text-danger-500">*</span>
                                </label>
                                <input type="number" 
                                       id="team1_score" 
                                       name="team1_score" 
                                       value="{{ old('team1_score', $match->team1_score) }}"
                                       min="0"
                                       class="mt-1 block w-full rounded-md border-gray-200 shadow-sm focus:border-court-500 focus:ring-court-500 p-3 border text-center font-display text-3xl"
                                       required>
                            </div>

                            <div>
                                <label for="team2_score" class="block text-sm font-medium text-gray-700">
                                    Skor tim putih <span class="text-danger-500">*</span>
                                </label>
                                <input type="number" 
                                       id="team2_score" 
                                       name="team2_score" 
                                       value="{{ old('team2_score', $match->team2_score) }}"
                                       min="0"
                                       class="mt-1 block w-full rounded-md border-gray-200 shadow-sm focus:border-court-500 focus:ring-court-500 p-3 border text-center font-display text-3xl"
                                       required>
                            </div>
                        </div>

                        <!-- Auto Winner Info -->
                        <div class="mb-6 p-4 bg-court-50 border border-court-200 rounded-md">
                            <div class="flex items-center">
                                <svg class="w-5 h-5 mr-2 text-court-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <span class="text-sm text-court-800">
                                    <strong>Pemenang akan ditentukan otomatis</strong> berdasarkan skor tertinggi. 
                                    Jika skor sama, pertandingan akan dianggap seri.
                                </span>
                            </div>
                        </div>

                        <!-- Notes -->
                        <div class="mb-6">
                            <label for="notes" class="block text-sm font-medium text-gray-700">
                                Catatan
                            </label>
                            <textarea id="notes" 
                                      name="notes" 
                                      rows="3"
                                      class="mt-1 block w-full rounded-md border-gray-200 shadow-sm focus:border-court-500 focus:ring-court-500 p-3 border"
                                      placeholder="Catatan pertandingan...">{{ old('notes', $match->notes) }}</textarea>
                        </div>

                        <div class="flex justify-end space-x-3">
                            <a href="{{ route('matches.show', $match) }}" 
                               class="px-4 py-2.5 border border-gray-200 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-panel hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-court-500">
                                Batal
                            </a>
                            <button type="submit" 
                                    class="px-4 py-2.5 border border-transparent rounded-md shadow-sm text-sm font-medium text-black bg-court-600 hover:bg-court-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-court-500">
                                Simpan Skor
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
