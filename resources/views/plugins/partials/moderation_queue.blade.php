@if($canModerateQueue ?? false)
    @php
        $pluginLinkClass = 'text-[#0d5fc8] hover:underline focus-visible:underline';
        $qBtn = 'inline-flex items-center justify-center rounded-control border px-2 py-1 text-xs font-semibold leading-4 transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0f4c81]';
        $qBtnSecondary = $qBtn.' border-[#d8dce2] bg-white text-[#2f3a46] hover:border-[#b8c5d3] hover:bg-[#f7f9fc]';
        $qBtnApprove = $qBtn.' border-[#b9d6bd] bg-[#f1fbf2] text-[#1f5130] hover:bg-[#e3f5e6]';
        $qBtnReject = $qBtn.' border-[#0b3d67] bg-[#0f4c81] text-white hover:bg-[#0b3d67]';
        $qBtnDelete = $qBtn.' border-[#9f2230] bg-white text-[#9f2230] hover:bg-[#9f2230] hover:text-white';
        $qInput = 'w-full rounded-control border border-[#d8dce2] bg-white px-2 py-1 text-xs text-[#0f2133] placeholder:text-[#88919d] focus:border-[#8f3f1f] focus:outline-none focus:ring-2 focus:ring-[#8f3f1f]/25';
        $qPill = [
            'active' => 'border-[#b9d6bd] bg-[#f1fbf2] text-[#1f5130]',
            'moderated' => 'border-[#bfd6eb] bg-[#edf4fb] text-[#21435f]',
            'rejected' => 'border-[#efc2c6] bg-[#fff2f3] text-[#a63a45]',
            'rejected_final' => 'border-[#e2c6cc] bg-[#f8edf0] text-[#7b2735]',
        ];
        $qUserLabel = static fn ($u): string => $u?->username ?: ($u?->name ?: ($u?->email ?: 'Unknown author'));
    @endphp
    <details
        id="moderation-queue"
        class="overflow-hidden border-b border-[#d4a900] bg-[#f5d547] text-[#243342]"
        data-has-moderation-error="{{ $errors->has('note') ? '1' : '0' }}"
        data-keep-queue-open="{{ session('plugin_keep_queue_open') ? '1' : '0' }}"
        @if($errors->has('note') || session('plugin_keep_queue_open')) open @endif
    >
        <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-2 px-6 py-3 text-[#243342] md:px-10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f3f1f] [&::-webkit-details-marker]:hidden">
            <strong>Plugin Moderation Queue</strong>
            <small class="text-xs text-[#3d3200]">{{ __('plugin.moderation.queue.to_review', \App\Plugins\PluginReviewQueue::countLabels($pendingCounts)) }}</small>
        </summary>

        <div class="bg-white">

        @if($pendingCounts['plugins'] > $pendingPlugins->count() || $pendingCounts['releases'] > $pendingReleases->count())
            <p class="border-t border-[#d8dce2] px-3 py-1.5 text-xs text-[#5c6570]">{{ __('plugin.moderation.queue.latest_only', ['limit' => \App\Plugins\PluginReviewQueue::LIMIT]) }}</p>
        @endif

        @if($errors->has('note'))
            <p class="border-t border-[#d8dce2] bg-[#fff2f3] px-3 py-1.5 text-xs text-[#a63a45]" role="alert">{{ $errors->first('note') }}</p>
        @endif
        <ul class="divide-y divide-[#e5e7eb] border-t border-[#d8dce2]">
            @foreach($pendingPlugins as $pendingPlugin)
                @php
                    $itemAuthor = $pendingPlugin->owner;
                    $itemAuthorName = $qUserLabel($itemAuthor);
                    $itemCanBan = $itemAuthor && (int) $itemAuthor->id !== (int) auth()->id();
                    $itemAutoPublish = (bool) ($itemAuthor?->getAttribute('can_auto_publish') ?? false);
                    $releaseCount = (int) ($pendingPlugin->releases_count ?? 0);
                @endphp
                <li class="px-3 py-2">
                    <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-1.5">
                        <div class="min-w-0 flex-1 basis-64">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="rounded-control bg-[#eef1f5] px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-[#5c6570]">Plugin</span>
                                <a class="text-sm font-semibold {{ $pluginLinkClass }}" href="{{ route('plugins.show', $pendingPlugin) }}">{{ $pendingPlugin->name }}</a>
                                <span class="inline-flex items-center rounded-pill border px-2 py-0.5 text-[11px] font-semibold {{ $qPill[$pendingPlugin->status->value] ?? 'border-[#cabca8] bg-white text-[#3a4a5b]' }}">{{ $pendingPlugin->status->label() }}</span>
                            </div>
                            <p class="mt-0.5 text-xs text-[#5c6570]">
                                {{ $pendingPlugin->type?->name ?? 'Unknown type' }} · {{ \App\Support\LocalTime::format($pendingPlugin->created_at, 'date') }} ·
                                @if($itemAuthor?->id)
                                    <x-member-link :user="$itemAuthor->id" class="{{ $pluginLinkClass }}">{{ $itemAuthorName }}</x-member-link>
                                @else
                                    {{ $itemAuthorName }}
                                @endif
                                <span class="sr-only">Author: {{ $itemAuthorName }}</span>
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <form method="post" action="{{ route('plugins.moderate', $pendingPlugin) }}">
                                @csrf
                                <button type="submit" name="action" value="approve" class="{{ $qBtnApprove }}">Approve</button>
                            </form>
                            <button
                                type="button"
                                class="{{ $qBtnReject }}"
                                data-plugin-reject-open
                                data-action="{{ route('plugins.moderate', $pendingPlugin) }}"
                                data-title="Reject this plugin?"
                                data-context="“{{ $pendingPlugin->name }}” by {{ $itemAuthorName }}"
                            >Reject</button>
                            @if($releaseCount > 0)
                                <a class="{{ $qBtnSecondary }}" href="{{ route('plugins.download', $pendingPlugin) }}">Download</a>
<x-email-author :user="$itemAuthor" :subject="$pendingPlugin->name" :classes="$qBtnSecondary" />
                            @endif
                            @if($itemAuthor?->id && ! $itemAutoPublish)
                                <form method="post" action="{{ route('plugins.grant-auto-publish', $pendingPlugin) }}">
                                    @csrf
                                    <button type="submit" class="{{ $qBtnSecondary }}" title="Grant Auto-Publish to Author">Auto-publish</button>
                                </form>
                            @endif
                            <button
                                type="button"
                                class="{{ $qBtnDelete }}"
                                data-plugin-delete-open
                                data-action="{{ route('plugins.destroy', $pendingPlugin) }}"
                                data-title="Delete this plugin permanently?"
                                data-context="“{{ $pendingPlugin->name }}” by {{ $itemAuthorName }}"
                                data-summary="{{ trans_choice('{0} The plugin will be deleted.|{1} The plugin and its 1 release will be deleted.|[2,*] The plugin and all :count releases will be deleted.', $releaseCount, ['count' => $releaseCount]) }}"
                                data-all-label="Also remove all plugins and releases by member “{{ $itemAuthorName }}”"
                                data-all-hint="Every plugin they own and every release they uploaded."
                                data-ban-label="{{ $itemCanBan ? 'Also permanently ban member “'.$itemAuthorName.'”' : '' }}"
                                data-confirm="Delete Plugin"
                            >Delete</button>
                        </div>
                    </div>
                    @if($itemAuthor?->id && $itemAutoPublish)
                        <p class="mt-1 text-xs text-[#1f5130]">Auto-publish already enabled for this author.</p>
                    @endif
                    @if($pendingPlugin->moderatorNotes->count() > 0)
                        <details class="mt-1 text-xs">
                            <summary class="cursor-pointer font-medium text-[#304458]">Previous notes ({{ $pendingPlugin->moderatorNotes->count() }})</summary>
                            <ul class="mt-1 grid gap-1">
                                @foreach($pendingPlugin->moderatorNotes as $note)
                                    <li class="border border-[#e5e7eb] px-2 py-1 text-[#304458]">
                                        <span class="text-[#5c6570]">{{ \App\Support\LocalTime::format($note->created_at) }} · {{ $qUserLabel($note->moderator) === 'Unknown author' ? 'System' : $qUserLabel($note->moderator) }}:</span>
                                        {{ $note->note }}
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </li>
            @endforeach

            @foreach($pendingReleases as $pendingRelease)
                @php
                    $itemPlugin = $pendingRelease->plugin;
                    $itemAuthor = $pendingRelease->uploadedBy ?? $itemPlugin?->owner;
                    $itemAuthorName = $qUserLabel($itemAuthor);
                    $itemCanBan = $itemAuthor && (int) $itemAuthor->id !== (int) auth()->id();
                    $itemAutoPublish = (bool) ($itemAuthor?->getAttribute('can_auto_publish') ?? false);
                    $versionRaw = trim((string) $pendingRelease->version);
                    $versionLabel = \Illuminate\Support\Str::startsWith(strtolower($versionRaw), 'v') ? $versionRaw : 'v'.$versionRaw;
                    $itemNotes = $itemPlugin?->moderatorNotes ?? collect();
                @endphp
                <li class="px-3 py-2">
                    <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-1.5">
                        <div class="min-w-0 flex-1 basis-64">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="rounded-control bg-[#eef1f5] px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-[#5c6570]">Release</span>
                                @if($itemPlugin)
                                    <a class="text-sm font-semibold {{ $pluginLinkClass }}" href="{{ route('plugins.show', $itemPlugin) }}">{{ $itemPlugin->name }} {{ $versionLabel }}</a>
                                @else
                                    <span class="text-sm font-semibold">Unknown plugin {{ $versionLabel }}</span>
                                @endif
                                @if($itemPlugin && ! $itemPlugin->releases()->where('status', \Filagora\Plugins\Enums\PluginStatus::ACTIVE->value)->exists())
                                    <span class="rounded-control bg-[#eef1f5] px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-[#5c6570]">New plugin</span>
                                @endif
                                <span class="inline-flex items-center rounded-pill border px-2 py-0.5 text-[11px] font-semibold {{ $qPill[$pendingRelease->status->value] ?? 'border-[#cabca8] bg-white text-[#3a4a5b]' }}">{{ $pendingRelease->status->label() }}</span>
                            </div>
                            <p class="mt-0.5 text-xs text-[#5c6570]">
                                {{ \App\Support\LocalTime::format($pendingRelease->created_at, 'date') }} ·
                                @if($itemAuthor?->id)
                                    <x-member-link :user="$itemAuthor->id" class="{{ $pluginLinkClass }}">{{ $itemAuthorName }}</x-member-link>
                                @else
                                    {{ $itemAuthorName }}
                                @endif
                                <span class="sr-only">Release author: {{ $itemAuthorName }}</span>
                            </p>
                        </div>
                        @if($itemPlugin)
                            <div class="flex flex-wrap items-center gap-1.5">
                                <form method="post" action="{{ route('plugins.release.moderate', ['plugin' => $itemPlugin, 'release' => $pendingRelease]) }}">
                                    @csrf
                                    <button type="submit" name="action" value="approve" class="{{ $qBtnApprove }}">Approve</button>
                                </form>
                                <button
                                    type="button"
                                    class="{{ $qBtnReject }}"
                                    data-plugin-reject-open
                                    data-action="{{ route('plugins.release.moderate', ['plugin' => $itemPlugin, 'release' => $pendingRelease]) }}"
                                    data-title="Reject this release?"
                                    data-context="“{{ $itemPlugin->name }} {{ $versionLabel }}” by {{ $itemAuthorName }}"
                                >Reject</button>
                                <a class="{{ $qBtnSecondary }}" href="{{ route('plugins.release.download', ['plugin' => $itemPlugin, 'release' => $pendingRelease]) }}">Download</a>
<x-email-author :user="$itemAuthor" :subject="(string) $itemPlugin?->name" :classes="$qBtnSecondary" />
                                @if($itemAuthor?->id && ! $itemAutoPublish)
                                    <form method="post" action="{{ route('plugins.release.grant-auto-publish', ['plugin' => $itemPlugin, 'release' => $pendingRelease]) }}">
                                        @csrf
                                        <button type="submit" class="{{ $qBtnSecondary }}" title="Grant Auto-Publish to Release Author">Auto-publish</button>
                                    </form>
                                @endif
                                <button
                                    type="button"
                                    class="{{ $qBtnDelete }}"
                                    data-plugin-delete-open
                                    data-action="{{ route('plugins.release.destroy', ['plugin' => $itemPlugin, 'release' => $pendingRelease]) }}"
                                    data-title="Delete this release permanently?"
                                    data-context="“{{ $itemPlugin->name }} {{ $versionLabel }}” by {{ $itemAuthorName }}"
                                    data-summary="This release and its package file will be deleted. The plugin stays."
                                    data-all-label="Also remove all releases uploaded by member “{{ $itemAuthorName }}”"
                                    data-all-hint="Every release they uploaded, including on other plugins."
                                    data-ban-label="{{ $itemCanBan ? 'Also permanently ban member “'.$itemAuthorName.'”' : '' }}"
                                    data-confirm="Delete Release"
                                >Delete</button>
                            </div>
                        @endif
                    </div>
                    @if($itemAuthor?->id && $itemAutoPublish)
                        <p class="mt-1 text-xs text-[#1f5130]">Auto-publish already enabled for this release author.</p>
                    @endif
                    @if($itemNotes->count() > 0)
                        <details class="mt-1 text-xs">
                            <summary class="cursor-pointer font-medium text-[#304458]">Previous notes ({{ $itemNotes->count() }})</summary>
                            <ul class="mt-1 grid gap-1">
                                @foreach($itemNotes as $note)
                                    <li class="border border-[#e5e7eb] px-2 py-1 text-[#304458]">
                                        <span class="text-[#5c6570]">{{ \App\Support\LocalTime::format($note->created_at) }} · {{ $qUserLabel($note->moderator) === 'Unknown author' ? 'System' : $qUserLabel($note->moderator) }}:</span>
                                        {{ $note->note }}
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </li>
            @endforeach

            @if($pendingPlugins->isEmpty() && $pendingReleases->isEmpty())
                <li class="px-3 py-2"><small class="text-xs text-[#5c6570]">Nothing to review.</small></li>
            @endif
        </ul>
        </div>
    </details>
    @push('modals')
        @include('plugins.partials.delete_dialog')
        @include('plugins.partials.reject_dialog')
    @endpush
@endif
