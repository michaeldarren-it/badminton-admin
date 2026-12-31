@props(['grade'])

<span {{ $attributes->class([
    'inline-flex h-7 w-7 shrink-0 items-center justify-center rounded font-display text-sm',
    'bg-court-600 text-black' => $grade === 'A',
    'bg-gray-900 text-black' => $grade === 'B',
    'border border-court-300 text-court-700' => $grade === 'C',
    'border border-gray-300 text-gray-600' => ! in_array($grade, ['A', 'B', 'C']),
]) }} title="Grade {{ $grade }}">{{ $grade }}</span>
