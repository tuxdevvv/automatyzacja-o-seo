<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;

class TwoFactorController
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $pending = $user->two_factor_secret !== null && ! $user->hasConfirmedTwoFactor();

        return view('admin.two-factor', [
            'enabled' => $user->two_factor_secret !== null,
            'confirmed' => $user->hasConfirmedTwoFactor(),
            'qr' => $pending ? $user->twoFactorQrCodeSvg() : null,
            'otpUrl' => $pending ? $user->twoFactorQrCodeUrl() : null,
            'manualKey' => $pending ? trim(chunk_split(decrypt($user->two_factor_secret), 4, ' ')) : null,
            // Recovery codes are shown once: right after confirming 2FA or regenerating them.
            'recoveryCodes' => $user->hasConfirmedTwoFactor()
                && (session('show-recovery') || session('status') === 'two-factor-authentication-confirmed')
                ? $user->recoveryCodes() : [],
        ]);
    }

    /** New recovery codes, shown once. */
    public function regenerateCodes(Request $request, GenerateNewRecoveryCodes $generate): RedirectResponse
    {
        abort_unless($request->user()->hasConfirmedTwoFactor(), 403);
        $generate($request->user());

        return redirect()->route('admin.two-factor')->with('show-recovery', true);
    }
}
