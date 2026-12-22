<?php

namespace App\Cms\Http\Controllers;

use App\Cms\Services\LinkedInCompanyPublisher;
use App\Core\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LinkedInOAuthController extends Controller
{
    protected function authorizeStaff(): ?RedirectResponse
    {
        $user = auth()->user();
        if (! $user) {
            return redirect()->guest(route('filament.admin.auth.login'));
        }
        if (! $user->hasModulePermission('admin.careers') && ! $user->hasModulePermission('admin.settings')) {
            abort(403);
        }

        return null;
    }

    public function redirect(Request $request, LinkedInCompanyPublisher $publisher): RedirectResponse
    {
        if ($redirect = $this->authorizeStaff()) {
            return $redirect;
        }

        if (! $publisher->hasOAuthAppCredentials()) {
            return redirect('/admin/job-postings')
                ->with('linkedin_oauth_error', 'Set LINKEDIN_CLIENT_ID and LINKEDIN_CLIENT_SECRET in .env before connecting LinkedIn.');
        }

        $state = Str::random(40);
        $request->session()->put('linkedin_oauth_state', $state);

        $url = $publisher->buildAuthorizationUrl(
            state: $state,
            redirectUri: route('admin.linkedin.callback'),
        );

        return redirect()->away($url);
    }

    public function callback(Request $request, LinkedInCompanyPublisher $publisher): RedirectResponse
    {
        if ($redirect = $this->authorizeStaff()) {
            return $redirect;
        }

        if ($request->filled('error')) {
            $desc = (string) ($request->query('error_description') ?: $request->query('error'));

            return redirect('/admin/job-postings')
                ->with('linkedin_oauth_error', "LinkedIn authorization cancelled or failed: {$desc}");
        }

        $expectedState = (string) $request->session()->get('linkedin_oauth_state', '');
        $receivedState = (string) $request->query('state', '');
        if ($expectedState === '' || $receivedState === '' || ! hash_equals($expectedState, $receivedState)) {
            return redirect('/admin/job-postings')
                ->with('linkedin_oauth_error', 'Invalid LinkedIn OAuth state token. Please try connecting again.');
        }

        $request->session()->forget('linkedin_oauth_state');

        $code = (string) $request->query('code', '');
        if ($code === '') {
            return redirect('/admin/job-postings')
                ->with('linkedin_oauth_error', 'LinkedIn callback did not include an authorization code.');
        }

        try {
            $tokenData = $publisher->exchangeCodeForToken($code, route('admin.linkedin.callback'));
            $org = $publisher->resolveAdministeredOrganization($tokenData['access_token']);
            $orgId = $org['id'] ?? $publisher->organizationId();

            $publisher->storeConnection(
                accessToken: $tokenData['access_token'],
                expiresIn: $tokenData['expires_in'],
                organizationId: $orgId,
                organizationName: $org['name'] ?? null,
            );

            $statusMsg = $orgId
                ? "LinkedIn Company Page (ID: {$orgId}) connected for automatic job posting."
                : 'LinkedIn OAuth token saved. Add LINKEDIN_ORGANIZATION_ID to .env or Company Page settings to start auto-posting.';

            return redirect('/admin/job-postings')
                ->with('linkedin_oauth_success', $statusMsg);
        } catch (\Throwable $e) {
            return redirect('/admin/job-postings')
                ->with('linkedin_oauth_error', $e->getMessage());
        }
    }

    public function disconnect(LinkedInCompanyPublisher $publisher): RedirectResponse
    {
        if ($redirect = $this->authorizeStaff()) {
            return $redirect;
        }

        $publisher->disconnect();

        return redirect('/admin/job-postings')
            ->with('linkedin_oauth_success', 'LinkedIn Company Page connection removed.');
    }
}
