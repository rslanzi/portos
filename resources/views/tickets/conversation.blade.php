<div class="flex flex-col gap-5">
    @forelse ($getState() ?? [] as $message)
        @php
            $isInternal = $message->visibility === \App\Domain\Tickets\Enums\MessageVisibility::Internal;
            $isCustomer = $message->author_kind === \App\Domain\Tickets\Enums\AuthorKind::Customer;
            $author = $message->authorIdentity?->name ?? $message->authorAgent?->name ?? $message->author_kind->label();
        @endphp

        <article @class(['flex max-w-[85%] gap-3', 'self-end flex-row-reverse' => ! $isCustomer, 'self-start' => $isCustomer])>
            <span aria-hidden="true" @class([
                'flex size-9 shrink-0 items-center justify-center rounded-full text-sm font-semibold',
                'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-100' => $isCustomer,
                'bg-primary-600 text-white' => ! $isCustomer && ! $isInternal,
                'bg-warning-400 text-warning-950' => $isInternal,
            ])>{{ \Illuminate\Support\Str::of($author)->substr(0, 1)->upper() }}</span>

            <div class="flex min-w-0 flex-col gap-1">
                <header @class(['flex flex-wrap items-baseline gap-x-2 text-xs text-gray-500 dark:text-gray-400', 'justify-end' => ! $isCustomer])>
                    <span class="text-sm font-semibold text-gray-950 dark:text-white">{{ $author }}</span>
                    <span>{{ $message->author_kind->label() }}</span>
                    <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->timezone(app(\App\Filament\Support\DisplayFormat::class)->timezone())->format(app(\App\Filament\Support\DisplayFormat::class)->dateTime()) }}</time>
                </header>

                <div @class([
                    'rounded-2xl px-4 py-3 text-sm leading-6',
                    'rounded-tl-sm bg-gray-100 text-gray-900 dark:bg-white/5 dark:text-gray-100' => $isCustomer,
                    'rounded-tr-sm bg-primary-50 text-gray-900 dark:bg-primary-400/15 dark:text-gray-100' => ! $isCustomer && ! $isInternal,
                    'rounded-tr-sm border border-dashed border-warning-500 bg-warning-50 text-warning-950 dark:bg-warning-400/10 dark:text-warning-100' => $isInternal,
                ])>
                    @if ($isInternal)
                        <p class="mb-1 flex items-center gap-1 text-xs font-semibold">
                            <x-filament::icon icon="heroicon-m-lock-closed" class="size-3.5" />
                            {{ __('Internal note') }}
                        </p>
                    @endif

                    <p class="whitespace-pre-wrap wrap-anywhere">{{ $message->body }}</p>

                    @if ($message->attachments->isNotEmpty())
                        <ul class="mt-2 flex flex-col gap-1">
                            @foreach ($message->attachments as $attachment)
                                <li class="flex items-center gap-1.5 wrap-anywhere">
                                    <x-filament::icon icon="heroicon-m-paper-clip" class="size-4 shrink-0" />
                                    @if ($attachment->isDownloadable())
                                        <a class="font-medium underline underline-offset-2" href="{{ route('tickets.attachments.download', ['attachment' => $attachment->id]) }}">{{ $attachment->filename }}</a>
                                    @elseif ($attachment->scan_status === \App\Domain\Tickets\Enums\ScanStatus::Infected)
                                        {{ $attachment->filename }} ({{ __('removed: unsafe file') }})
                                    @else
                                        {{ $attachment->filename }} ({{ __('not available: awaiting or failed virus scan') }})
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </article>
    @empty
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('No messages yet') }}</p>
    @endforelse
</div>
