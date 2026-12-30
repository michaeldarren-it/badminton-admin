@props(['grade'])

<span {{ $attributes->class([
    'inline-flex h-7 w-7 shrink-0 items-center justify-center rounded font-display text-sm',
    'bg-gray-900 text-hura-300' => $grade === 'A',
    'bg-court-600 text-white' => $grade === 'B',
    'bg-court-100 text-court-800' => $grade === 'C',
    'bg-gray-100 text-gray-600' => ! in_array($grade, ['A', 'B', 'C']),
]) }} title="Grade {{ $grade }}">{{ $grade }}</span>
