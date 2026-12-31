<?php

namespace App\Http\Controllers;

use App\Support\Devices;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Kullanicinin acik oturumlarini uzaktan kapatmasi. */
class SessionController extends Controller
{
    public function destroy(Request $request, string $key): RedirectResponse
    {
        abort_unless(Devices::close($request, $key), 404);

        return redirect()->route('profile.edit')->with('status', __('account.session_closed'));
    }

    public function destroyOthers(Request $request): RedirectResponse
    {
        Devices::closeOthers($request);

        return redirect()->route('profile.edit')->with('status', __('account.session_closed'));
    }
}
