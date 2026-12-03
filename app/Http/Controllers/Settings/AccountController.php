<?php

namespace App\Http\Controllers\Settings;

use App\Actions\RequestAccountDeletion;
use App\Enums\ProductOnboardingStatus;
use App\Enums\RoleName;
use App\Events\PresenceChanged;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\AccountUpdateRequest;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Support\MemberPresence;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user()->loadMissing('profile.avatar', 'productOnboarding');
        $canManageDiscovery = $user->hasRole(RoleName::User)
            && $user->profile?->isComplete()
            && $user->productOnboarding?->status === ProductOnboardingStatus::Completed;

        return Inertia::render('settings/Account', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
            'isCastMember' => $user->profile->is_cast_member ?? false,
            'discoveryPreferences' => $canManageDiscovery ? $user->discoveryPreferences() : null,
        ]);
    }

    public function update(AccountUpdateRequest $request, MemberPresence $presence): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        if (! $request->user()->show_presence) {
            $presence->forget($request->user());
            PresenceChanged::dispatch($request->user(), false);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Compte mis à jour.')]);

        return $request->user()->email_verified_at === null
            ? to_route('verification.notice')
            : to_route('account.edit');
    }

    public function destroy(ProfileDeleteRequest $request, RequestAccountDeletion $requestDeletion): RedirectResponse
    {
        $user = $request->user();

        $requestDeletion->handle($user);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
