@props(['date'])

<span class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded bg-gray-900 leading-none text-white">
    <span class="font-display text-xl">{{ $date->format('d') }}</span>
    <span class="mt-0.5 text-xs text-hura-300">{{ $date->format('M') }}</span>
</span>
