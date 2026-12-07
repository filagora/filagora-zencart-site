{{-- The reply box: under the messages when they read oldest first, above them when newest first (#36). --}}
            <form method="post" action="{{ route('messages.reply', $conversation) }}" class="grid max-w-[760px] gap-2.5">
                @csrf
                <p id="message-reply-required-help" class="mb-1 text-sm text-[#5c6570]">Reply message is required.</p>
                <label class="grid gap-1.5">
                    <span class="text-sm font-semibold text-[#5c6570]">Reply</span>
                <div class="overflow-hidden border border-[#d8dce2] bg-white">
                    <x-markdown-toolbar target="message-reply-body" />
                    <div class="grid md:grid-cols-[minmax(0,1fr)_136px]">
                        <textarea
                            id="message-reply-body"
                            name="body"
                            rows="6"
                            class="min-h-[180px] w-full resize-y border-0 bg-transparent px-3 py-2.5 text-sm text-[#0f2133] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-0 focus-visible:outline-[#8f3f1f] md:border-r md:border-[#cabca8]"
                            required
                            aria-required="true"
                            aria-describedby="message-reply-required-help{{ $errors->reply->has('body') ? ' message-reply-body-error' : '' }}"
                            @if($errors->reply->has('body')) aria-invalid="true" @endif
                        >{{ old('body') }}</textarea>
                        <div class="grid grid-cols-3 content-start gap-1 border-t border-[#cabca8] p-2 md:border-l md:border-t-0 md:border-[#cabca8]">
                            <button class="inline-flex h-8 w-8 items-center justify-center rounded-control border border-[#cabca8] bg-white text-sm transition hover:border-[#8f3f1f] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f3f1f]" type="button" data-smiley-target="message-reply-body" data-smiley="🙂" title=":)">🙂</button>
                            <button class="inline-flex h-8 w-8 items-center justify-center rounded-control border border-[#cabca8] bg-white text-sm transition hover:border-[#8f3f1f] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f3f1f]" type="button" data-smiley-target="message-reply-body" data-smiley="🙁" title=":(">🙁</button>
                            <button class="inline-flex h-8 w-8 items-center justify-center rounded-control border border-[#cabca8] bg-white text-sm transition hover:border-[#8f3f1f] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f3f1f]" type="button" data-smiley-target="message-reply-body" data-smiley="😉" title=";)">😉</button>
                            <button class="inline-flex h-8 w-8 items-center justify-center rounded-control border border-[#cabca8] bg-white text-sm transition hover:border-[#8f3f1f] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f3f1f]" type="button" data-smiley-target="message-reply-body" data-smiley="😄" title=":D">😄</button>
                            <button class="inline-flex h-8 w-8 items-center justify-center rounded-control border border-[#cabca8] bg-white text-sm transition hover:border-[#8f3f1f] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f3f1f]" type="button" data-smiley-target="message-reply-body" data-smiley="😛" title=":P">😛</button>
                            <button class="inline-flex h-8 w-8 items-center justify-center rounded-control border border-[#cabca8] bg-white text-sm transition hover:border-[#8f3f1f] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f3f1f]" type="button" data-smiley-target="message-reply-body" data-smiley="😮" title=":o">😮</button>
                            <button class="inline-flex h-8 w-8 items-center justify-center rounded-control border border-[#cabca8] bg-white text-sm transition hover:border-[#8f3f1f] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f3f1f]" type="button" data-smiley-target="message-reply-body" data-smiley="👍" title=":thumbsup:">👍</button>
                            <button class="inline-flex h-8 w-8 items-center justify-center rounded-control border border-[#cabca8] bg-white text-sm transition hover:border-[#8f3f1f] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f3f1f]" type="button" data-smiley-target="message-reply-body" data-smiley="👎" title=":thumbsdown:">👎</button>
                        </div>
                    </div>
                </div>
                </label>
                @error('body', 'reply')
                    <p id="message-reply-body-error" class="text-sm text-[#dc3545]">{{ $message }}</p>
                @enderror
                <button class="w-fit rounded-surface border border-[#cabca8] bg-white px-3 py-2 text-sm font-semibold text-[#304458] transition hover:border-[#8f3f1f] hover:text-[#8f3f1f] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f3f1f]" type="button" data-markdown-preview data-markdown-source="message-reply-body" data-markdown-preview-panel="message-reply-body-preview">Preview</button>
                <section id="message-reply-body-preview" class="rounded-surface border border-[#cabca8] bg-[#f8f6f1] p-3" hidden>
                    <h3 class="text-sm font-semibold text-[#304458]">Preview</h3>
                    <div class="forum-rendered-content mt-2 text-sm text-[#304458]" data-reply-preview-content></div>
                </section>
                <button type="submit" class="w-fit rounded-surface border border-[#933c1f] bg-[#933c1f] px-3 py-2 text-sm font-semibold text-white transition hover:bg-[#7f3219] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8f3f1f]">Send Reply</button>
            </form>
