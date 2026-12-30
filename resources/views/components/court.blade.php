@props(['match', 'title' => null])

@php
    $live = $match->status !== 'completed';
    $sides = [1 => $match->matchPlayers->where('team_no', 1), 2 => $match->matchPlayers->where('team_no', 2)];
@endphp

<div {{ $attributes->class(['overflow-hidden rounded-lg border border-gray-200 bg-white']) }}>
    <div class="flex items-center justify-between gap-3 px-4 py-3">
        <p class="truncate text-sm font-semibold text-gray-900">{{ $title ?? 'Lapangan '.$match->court_no }}</p>
        <p class="flex shrink-0 items-center gap-2 text-xs text-gray-600">
            @if($live)
                <span class="h-2 w-2 rounded-full bg-hore-500"></span> Berlangsung sejak {{ ($match->started_at ?? $match->created_at)->format('H:i') }}
            @else
                Selesai
            @endif
        </p>
    </div>

    <div class="relative bg-court-600">
        <x-court-lines class="block w-full" />

        @foreach($sides as $team => $players)
            <ul class="absolute inset-y-[8%] flex w-[36%] flex-col justify-around {{ $team === 1 ? 'left-[4%]' : 'right-[4%]' }}">
                @foreach($players as $mp)
                    <li class="flex flex-col items-center gap-1">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold sm:h-8 sm:w-8 {{ $team === 1 ? 'bg-hura-400 text-gray-900' : 'bg-hore-500 text-white' }}">{{ $mp->player->grade }}</span>
                        <span class="max-w-full truncate rounded bg-court-900/80 px-1.5 text-xs font-medium leading-5 text-white">{{ $mp->player->name }}</span>
                    </li>
                @endforeach
            </ul>
        @endforeach

        {{-- Flip scoreboard over the net --}}
        <div class="absolute left-1/2 top-1/2 flex -translate-x-1/2 -translate-y-1/2 gap-1 font-display text-xl sm:text-3xl" aria-label="Skor">
            @foreach([1 => $match->team1_score, 2 => $match->team2_score] as $team => $score)
                <span class="flex h-11 w-10 items-center justify-center rounded bg-gray-900 sm:h-14 sm:w-14 {{ $team === 1 ? 'text-hura-300' : 'text-hore-300' }} {{ $match->winner_team && $match->winner_team != $team ? 'opacity-70' : '' }}">{{ $score ?? '–' }}</span>
            @endforeach
        </div>
    </div>

    @if(trim($slot))
        <div class="px-4 py-3">{{ $slot }}</div>
    @endif
</div>
