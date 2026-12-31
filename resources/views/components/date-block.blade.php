@props(['date'])

<span class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-md border border-gray-200 bg-gray-50 leading-none text-gray-900">
    <span class="font-display text-xl">{{ $date->format('d') }}</span>
    <span class="mt-0.5 text-xs font-semibold text-court-600">{{ $date->format('M') }}</span>
</span>
