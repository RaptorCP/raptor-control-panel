<?php

namespace Pterodactyl\Http\Requests\Admin\Settings;

use Illuminate\Validation\Rule;
use Pterodactyl\Traits\Helpers\AvailableLanguages;
use Pterodactyl\Http\Requests\Admin\AdminFormRequest;

class BaseSettingsFormRequest extends AdminFormRequest
{
    use AvailableLanguages;

    public function rules(): array
    {
        return [
            'app:name' => 'required|string|max:191',
            'raptor:dashboard:hero:eyebrow' => 'required|string|max:60',
            'raptor:dashboard:hero:title' => 'required|string|max:120',
            'raptor:dashboard:hero:description' => 'required|string|max:300',
            'pterodactyl:auth:2fa_required' => 'required|integer|in:0,1,2',
            'app:locale' => ['required', 'string', Rule::in(array_keys($this->getAvailableLanguages()))],
        ];
    }

    public function attributes(): array
    {
        return [
            'app:name' => 'Company Name',
            'raptor:dashboard:hero:eyebrow' => 'Public dashboard hero label',
            'raptor:dashboard:hero:title' => 'Public dashboard hero title',
            'raptor:dashboard:hero:description' => 'Public dashboard hero description',
            'pterodactyl:auth:2fa_required' => 'Require 2-Factor Authentication',
            'app:locale' => 'Default Language',
        ];
    }
}
