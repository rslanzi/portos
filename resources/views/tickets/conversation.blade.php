<div style="display: flex; flex-direction: column; gap: 0.75rem;">
    @foreach ($getState() ?? [] as $message)
        @php($isInternal = $message->visibility === \App\Domain\Tickets\Enums\MessageVisibility::Internal)

        <article style="border-radius: 0.5rem; padding: 0.75rem 1rem; border: {{ $isInternal ? '2px dashed rgb(217 119 6)' : '1px solid rgb(156 163 175 / 0.4)' }};">
            <header style="display: flex; flex-wrap: wrap; gap: 0.5rem; font-size: 0.875rem; font-weight: 600;">
                <span>{{ $message->authorIdentity?->name ?? $message->authorAgent?->name ?? $message->author_kind->label() }}</span>
                <span>{{ $message->author_kind->label() }}</span>
                @if ($isInternal)
                    <span>🔒 {{ __('Internal note') }}</span>
                @endif
                <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->timezone(config('app.display_timezone'))->format('d/m/Y H:i') }}</time>
            </header>

            <p style="white-space: pre-wrap; overflow-wrap: anywhere;">{{ $message->body }}</p>

            @foreach ($message->attachments as $attachment)
                <p>
                    @if ($attachment->isDownloadable())
                        <a style="text-decoration: underline;" href="{{ route('tickets.attachments.download', ['attachment' => $attachment->id]) }}">{{ $attachment->filename }}</a>
                    @elseif ($attachment->scan_status === \App\Domain\Tickets\Enums\ScanStatus::Infected)
                        {{ $attachment->filename }} ({{ __('removed: unsafe file') }})
                    @else
                        {{ $attachment->filename }} ({{ __('not available: awaiting or failed virus scan') }})
                    @endif
                </p>
            @endforeach
        </article>
    @endforeach
</div>
