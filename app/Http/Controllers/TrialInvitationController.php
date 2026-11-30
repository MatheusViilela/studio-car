<?php

namespace App\Http\Controllers;

use App\Services\TrialInvitationService;
use Illuminate\Contracts\View\View;

class TrialInvitationController extends Controller
{
    /**
     * The sign up form of the test environment, or why the link no longer works.
     */
    public function show(string $token, TrialInvitationService $invitations): View
    {
        if ($invitations->findUsable($token) === null) {
            return view('auth.invitation-unavailable');
        }

        return view('auth.register', ['invitation' => $token]);
    }
}
