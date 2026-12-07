{{--
    "Also ban the author" controls shared by the moderation queue forms. Posts
    ban, ban_reason, ban_duration and ban_until; the receiving action applies
    them through BanUserAction. Pass $collapsed to tuck the controls behind a
    disclosure where several forms sit side by side.
--}}
@if($collapsed ?? false)
<details class="border border-[#e7d3b8] bg-[#fbf7f0] p-3 text-sm text-[#304458]">
    <summary class="cursor-pointer font-semibold">Also ban {{ $authorName }}…</summary>
    <div class="mt-2 grid gap-2">
@else
<div class="grid gap-2 border border-[#e7d3b8] bg-[#fbf7f0] p-3">
@endif
        <label class="flex items-center gap-2 text-sm font-semibold text-[#304458]">
            <input type="checkbox" name="ban" value="1"> Also ban {{ $authorName }}
        </label>
        @include('forum.partials.ban_fields')
@if($collapsed ?? false)
    </div>
</details>
@else
</div>
@endif
