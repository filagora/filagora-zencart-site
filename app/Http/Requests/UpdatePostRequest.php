<?php

namespace App\Http\Requests;

use Closure;
use Filagora\Forums\Services\ForumAccess;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePostRequest extends FormRequest
{
    /** As long as a new post may be. */
    private const MAX_BODY = 20000;

    private const MAX_MODERATOR_BODY = 100000;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', $this->bodyLength()],
            'return_to' => ['nullable', 'string', 'max:2048'],
            'attachments' => ['array', 'max:5'],
            'attachments.*' => ['file', 'max:10240', 'mimes:jpg,jpeg,png,gif,webp,pdf,txt,zip,log'],
            'remove_attachments' => ['array'],
            'remove_attachments.*' => ['integer'],
        ];
    }

    /**
     * A post that is already longer than the limit, as some imported ones are, can still be edited,
     * but not grown. Line breaks count as one character, however the browser or the old forum wrote
     * them.
     */
    private function bodyLength(): Closure
    {
        $length = static fn (string $text): int => mb_strlen(str_replace("\r\n", "\n", $text));
        $limit = app(ForumAccess::class)->canModerate($this->user()) ? self::MAX_MODERATOR_BODY : self::MAX_BODY;
        $limit = max($limit, $length((string) $this->route('post')?->body));

        return static function (string $attribute, mixed $value, Closure $fail) use ($length, $limit): void {
            if (is_string($value) && $length($value) > $limit) {
                $fail('validation.max.string')->translate(['max' => $limit]);
            }
        };
    }
}
