<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class DiscoveryPreferenceUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('updateDiscoveryPreferences', $this->user()) === true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return self::preferenceRules(isCastMember: $this->user()->profile->is_cast_member ?? false);
    }

    /** @return array<string, list<string>> */
    public static function preferenceRules(string $prefix = '', bool $isCastMember = false): array
    {
        return [
            $prefix.'min_age' => [$prefix === '' ? 'required' : 'required_with:'.$prefix.'max_age', 'integer', 'between:18,120'],
            $prefix.'max_age' => [$prefix === '' ? 'required' : 'required_with:'.$prefix.'min_age', 'integer', 'between:18,120', 'gte:'.$prefix.'min_age'],
            $prefix.'min_common_interests' => [...($prefix === '' ? [] : ['sometimes']), 'required', 'integer', 'between:0,100'],
            $prefix.'cast_members_only' => ['sometimes', 'required', 'boolean', ...($isCastMember ? [] : ['declined'])],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return self::preferenceAttributes();
    }

    /** @return array<string, string> */
    public static function preferenceAttributes(string $prefix = ''): array
    {
        return [
            $prefix.'min_age' => __('account.settings.discovery.min_age'),
            $prefix.'max_age' => __('account.settings.discovery.max_age'),
            $prefix.'min_common_interests' => __('account.settings.discovery.min_common_interests'),
            $prefix.'cast_members_only' => __('account.settings.discovery.cast_members_only'),
        ];
    }
}
