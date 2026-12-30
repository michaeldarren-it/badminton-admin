<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Pemain
            </h2>
            <div class="text-sm text-gray-500">
                {{ $players->total() }} pemain
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Success Message -->
            @if (session('success'))
                <div class="mb-6 p-4 bg-court-50 border border-court-200 text-court-800 rounded-md flex items-center">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    {{ session('success') }}
                </div>
            @endif

            <!-- Actions Bar -->
            <div class="bg-white rounded-lg border border-gray-200 p-5 sm:p-6 mb-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Daftar Pemain</h3>
                        <p class="text-sm text-gray-500 mt-1">Kelola data pemain komunitas PB Hura Hore</p>
                    </div>
                    <a href="{{ route('players.create') }}" 
                       class="inline-flex items-center justify-center px-4 py-2.5 bg-court-600 text-white rounded-md hover:bg-court-700 transition-colors text-sm font-medium">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        Tambah Pemain
                    </a>
                </div>
                <!-- Search and Filter -->
                <form method="GET" action="{{ route('players.index') }}" class="mt-6 flex flex-col sm:flex-row gap-4">
                    <div class="flex-1">
                        <div class="relative">
                            <input type="text" 
                                   name="search"
                                   value="{{ request('search') }}"
                                   placeholder="Cari nama pemain..." 
                                   class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-md focus:ring-2 focus:ring-court-500 focus:border-court-500">
                            <svg class="w-5 h-5 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                        </div>
                    </div>
                    <select name="grade" 
                            class="px-4 py-2.5 border border-gray-200 rounded-md focus:ring-2 focus:ring-court-500 focus:border-court-500"
                            onchange="this.form.submit()">
                        <option value="">Semua Grade</option>
                        <option value="A" {{ request('grade') == 'A' ? 'selected' : '' }}>Grade A</option>
                        <option value="B" {{ request('grade') == 'B' ? 'selected' : '' }}>Grade B</option>
                        <option value="C" {{ request('grade') == 'C' ? 'selected' : '' }}>Grade C</option>
                        <option value="D" {{ request('grade') == 'D' ? 'selected' : '' }}>Grade D</option>
                    </select>
                    <select name="is_active" 
                            class="px-4 py-2.5 border border-gray-200 rounded-md focus:ring-2 focus:ring-court-500 focus:border-court-500"
                            onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="1" {{ request('is_active') == '1' ? 'selected' : '' }}>Aktif</option>
                        <option value="0" {{ request('is_active') == '0' ? 'selected' : '' }}>Tidak Aktif</option>
                    </select>
                </form>
            </div>

            <!-- Roster -->
            @if($players->count())
            <ul class="panel divide-y divide-gray-100">
                @foreach($players as $player)
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-2 p-3 sm:px-5 {{ $player->is_active ? '' : 'bg-gray-50 text-gray-500' }}">
                        <x-grade :grade="$player->grade" class="!h-10 !w-10 !text-lg" />
                        <a href="{{ route('players.show', $player) }}" class="min-w-0 flex-1 basis-40 hover:underline">
                            <span class="block truncate font-semibold">{{ $player->name }}</span>
                            <span class="tabular block text-sm text-gray-500">{{ $player->phone ?: 'Tanpa nomor telepon' }}</span>
                        </a>
                        <span class="w-24 text-sm {{ $player->is_member ? 'font-medium text-court-700' : 'text-gray-500' }}">{{ $player->is_member ? 'Member' : 'Non-member' }}</span>
                        <span class="hidden w-24 text-sm text-gray-500 sm:block">{{ $player->is_active ? 'Aktif' : 'Tidak aktif' }}</span>
                        <span class="flex gap-1">
                            <a href="{{ route('players.show', $player) }}" class="btn btn-line">Lihat</a>
                            <a href="{{ route('players.edit', $player) }}" class="btn text-gray-700 hover:bg-gray-100">Edit</a>
                        </span>
                    </li>
                @endforeach
            </ul>
            @endif

            <!-- Empty State -->
            @if($players->count() === 0)
                <div class="bg-white rounded-lg border border-gray-200 p-12 text-center">
                    <svg class="w-16 h-16 mx-auto mb-4 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Belum ada pemain</h3>
                    <p class="text-gray-500 mb-6">Mulai dengan menambahkan pemain pertama</p>
                    <a href="{{ route('players.create') }}" 
                       class="inline-flex items-center justify-center px-4 py-2.5 bg-court-600 text-white rounded-md hover:bg-court-700 transition-colors text-sm font-medium">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        Tambah Pemain Pertama
                    </a>
                </div>
            @endif

            <!-- Pagination -->
            @if($players->hasPages())
                <div class="mt-6">
                    {{ $players->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>