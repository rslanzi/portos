<ol class="ms-1 flex flex-col gap-4 border-s border-gray-200 text-sm dark:border-white/10">
    @foreach ($getState() ?? [] as $event)
        <li class="relative ps-5">
            <span aria-hidden="true" class="absolute -start-1 top-1.5 size-2 rounded-full bg-primary-500"></span>
            <p class="font-medium text-gray-950 dark:text-white">
                {{ $event->event_type->label() }}
                @if (isset($event->metadata['from'], $event->metadata['to']))
                    <span class="font-normal">({{ \App\Domain\Tickets\Enums\TicketState::from($event->metadata['from'])->label() }} → {{ \App\Domain\Tickets\Enums\TicketState::from($event->metadata['to'])->label() }})</span>
                @endif
            </p>
            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $event->actor_kind->label() }}, {{ $event->occurred_at->timezone(app(\App\Filament\Support\DisplayFormat::class)->timezone())->format(app(\App\Filament\Support\DisplayFormat::class)->dateTime()) }}</p>
        </li>
    @endforeach
</ol>
