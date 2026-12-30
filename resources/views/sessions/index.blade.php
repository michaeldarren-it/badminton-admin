<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2>Sesi bermain</h2>
            <a href="{{ route('sessions.create') }}" class="btn btn-court"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg> Buat sesi</a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <p role="status" class="mb-6 rounded-md bg-court-100 px-4 py-3 text-sm font-medium text-court-800">{{ session('success') }}</p>
            @endif

            <ul class="panel divide-y divide-gray-100">
                @forelse($sessions as $session)
                    <li class="flex flex-wrap items-center gap-x-6 gap-y-3 p-4 sm:px-5">
                        <a href="{{ route('sessions.show', $session) }}" class="group flex min-w-0 flex-1 basis-64 items-center gap-4">
                            <x-date-block :date="$session->session_date" />
                            <span class="min-w-0">
                                <span class="block truncate font-semibold group-hover:underline">{{ $session->location }}</span>
                                <span class="block text-sm text-gray-500">{{ $session->session_date->format('Y') }}{{ $session->session_date->isToday() ? ', hari ini' : '' }}</span>
                            </span>
                        </a>
                        <dl class="tabular grid flex-1 basis-60 grid-cols-3 text-sm">
                            @foreach(['Lapangan' => $session->courts_count, 'Pemain' => $session->attendances->count(), 'Match' => $session->matches->count()] as $label => $count)
                                <div>
                                    <dt class="text-xs text-gray-500">{{ $label }}</dt>
                                    <dd class="font-semibold">{{ $count }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        <div class="flex items-center gap-1">
                            <a href="{{ route('sessions.show', $session) }}" class="btn btn-line">Detail</a>
                            <a href="{{ route('sessions.edit', $session) }}" class="btn text-gray-700 hover:bg-gray-100">Edit</a>
                            <form action="{{ route('sessions.destroy', $session) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus sesi ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger">Hapus</button>
                            </form>
                        </div>
                    </li>
                @empty
                    <li class="p-12 text-center text-gray-600">Belum ada sesi bermain. Buat sesi pertama untuk mulai mendaftarkan pemain.</li>
                @endforelse
            </ul>

            <div class="mt-6">{{ $sessions->links() }}</div>
        </div>
    </div>
</x-app-layout>
