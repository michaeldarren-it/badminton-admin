<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Periode Membership</h2>
            <a href="{{ route('membership-periods.create') }}" class="inline-flex items-center justify-center px-4 py-2.5 bg-court-600 text-black rounded-md hover:bg-court-700 transition-colors text-sm font-medium">
                Buat Periode
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-6 p-4 bg-court-50 border border-court-200 text-court-800 rounded-md">
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-panel rounded-lg border border-gray-200 overflow-hidden">
                <div class="p-5 sm:p-6">
                    <div class="hidden sm:block overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Nama</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Periode</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Biaya</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-panel divide-y divide-gray-200">
                                @forelse($periods as $period)
                                    <tr>
                                        <td class="px-4 py-3 text-sm text-gray-900 font-medium">{{ $period->name }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-700">
                                            {{ $period->start_date->format('d M Y') }} - {{ $period->end_date->format('d M Y') }}
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-700">Rp {{ number_format($period->fee_amount, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right text-sm">
                                            <a href="{{ route('financial.membership-payments', ['membership_period_id' => $period->id]) }}" class="text-court-600 hover:text-court-800 font-medium">
                                                Kelola Pembayaran
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-8 text-center text-gray-500">Belum ada periode membership</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="sm:hidden divide-y divide-gray-100">
                        @forelse($periods as $period)
                            <div class="py-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold text-gray-900">{{ $period->name }}</div>
                                        <div class="mt-1 text-xs text-gray-500">{{ $period->start_date->format('d M Y') }} - {{ $period->end_date->format('d M Y') }}</div>
                                        <div class="mt-2 text-sm font-bold text-gray-900">Rp {{ number_format($period->fee_amount, 0, ',', '.') }}</div>
                                    </div>
                                    <div class="shrink-0">
                                        <a href="{{ route('financial.membership-payments', ['membership_period_id' => $period->id]) }}" class="inline-flex items-center justify-center px-3 py-2 bg-court-50 text-court-600 rounded-md hover:bg-court-100 text-sm font-medium">
                                            Kelola
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="py-10 text-center text-gray-500">Belum ada periode membership</div>
                        @endforelse
                    </div>

                    <div class="mt-6">
                        {{ $periods->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
