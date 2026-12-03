<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\DiscoveryPreferenceUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class DiscoveryPreferenceController extends Controller
{
    public function update(DiscoveryPreferenceUpdateRequest $request): RedirectResponse
    {
        $request->user()->saveDiscoveryPreferences($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('account.settings.discovery.saved')]);

        return to_route('account.edit');
    }
}
