<div class="grid gap-2">
    <label class="flex items-start gap-2 text-sm" for="plugin-release-accept-terms">
        <input
            type="checkbox"
            id="plugin-release-accept-terms"
            name="accept_terms"
            value="1"
            class="mt-0.5"
            required
            @checked(old('accept_terms'))
            @if($errors->has('accept_terms')) aria-invalid="true" aria-describedby="plugin-release-accept-terms-error" @endif
        >
        <span>{{ __('plugin.release_terms.label') }} <a href="https://docs.zen-cart.com/dev/plugins/rules/#addoncontribution-requirements" target="_blank" rel="noopener" class="underline">{{ __('plugin.release_terms.link') }}</a> {{ __('plugin.release_terms.and') }} <a href="https://docs.zen-cart.com/dev/plugins/github/#github-links-in-support-threads" target="_blank" rel="noopener" class="underline">{{ __('plugin.release_terms.github_link') }}</a>.</span>
    </label>
    @if($errors->has('accept_terms'))
        <p id="plugin-release-accept-terms-error" class="text-sm text-[#dc3545]">{{ $errors->first('accept_terms') }}</p>
    @endif
</div>
