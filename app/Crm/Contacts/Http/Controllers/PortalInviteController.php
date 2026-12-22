<?php

namespace App\Crm\Contacts\Http\Controllers;

use App\Core\Http\Controllers\Controller;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Contacts\Services\PortalInviteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PortalInviteController extends Controller
{
    public function show(string $token)
    {
        $contact = CrmContact::where('portal_invite_token', $token)
            ->where('portal_invite_expires_at', '>', now())
            ->firstOrFail();

        return view('portal.accept-invite', compact('contact', 'token'));
    }

    public function accept(Request $request, string $token, PortalInviteService $service)
    {
        $validated = $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = $service->acceptInvite($token, $validated['password']);
        Auth::login($user);

        return redirect('/portal');
    }
}
