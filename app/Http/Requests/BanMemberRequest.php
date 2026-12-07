<?php

namespace App\Http\Requests;

use App\Actions\BanUserAction;
use App\Models\User;
use Filagora\Forums\Services\ForumAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BanMemberRequest extends FormRequest
{
    protected $errorBag = 'ban';

    /**
     * Forum moderators ban, and never themselves.
     */
    public function authorize(ForumAccess $access): bool
    {
        $viewer = $this->user();
        $member = $this->route('user');

        return $viewer instanceof User && $member instanceof User && ! $member->is($viewer) && $access->canModerate($viewer);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'ban_reason' => ['nullable', 'string', 'max:4000'],
            'ban_duration' => ['required', Rule::in([...array_keys(BanUserAction::DURATIONS), 'permanent', 'custom'])],
            'ban_until' => ['nullable', 'required_if:ban_duration,custom', 'date', 'after:now'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['ban_until.required_if' => 'Choose an end date for a custom-length ban.'];
    }
}
