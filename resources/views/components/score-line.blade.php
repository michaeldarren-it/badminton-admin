@props(['match'])

@php
    $names = fn ($team) => $match->matchPlayers->where('team_no', $team)->map(fn ($mp) => $mp->player->name);
@endphp

<a href="{{ route('matches.show', $match) }}" {{ $attributes->class(['grid grid-cols-[1fr_auto_1fr] items-center gap-3 rounded py-3 hover:bg-gray-50 sm:gap-5']) }}>
    <span class="min-w-0 text-right text-sm {{ $match->winner_team == 1 ? 'font-semibold' : 'text-gray-600' }}">
        @foreach($names(1) as $name)<span class="block truncate">{{ $name }}</span>@endforeach
    </span>
    <span class="flex gap-1 font-display text-lg">
        <span class="flex h-10 w-10 items-center justify-center rounded border border-gray-200 bg-black text-court-600">{{ $match->team1_score ?? '–' }}</span>
        <span class="flex h-10 w-10 items-center justify-center rounded border border-gray-200 bg-black text-gray-900">{{ $match->team2_score ?? '–' }}</span>
    </span>
    <span class="min-w-0 text-sm {{ $match->winner_team == 2 ? 'font-semibold' : 'text-gray-600' }}">
        @foreach($names(2) as $name)<span class="block truncate">{{ $name }}</span>@endforeach
    </span>
</a>
