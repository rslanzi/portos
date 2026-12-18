<ul style="display: flex; flex-direction: column; gap: 0.25rem; font-size: 0.875rem;">
    @foreach ($getState() ?? [] as $event)
        <li>
            {{ $event->occurred_at->timezone(config('app.display_timezone'))->format('d/m/Y H:i') }} · {{ $event->event_type->label() }} · {{ $event->actor_kind->label() }}
            @if (isset($event->metadata['from'], $event->metadata['to']))
                ({{ \App\Domain\Tickets\Enums\TicketState::from($event->metadata['from'])->label() }} → {{ \App\Domain\Tickets\Enums\TicketState::from($event->metadata['to'])->label() }})
            @endif
        </li>
    @endforeach
</ul>
