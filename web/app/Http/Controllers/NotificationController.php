<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\View\View;

class NotificationController extends Controller
{
    private const PER_PAGE = 20;

    public function index(Request $request): View
    {
        $user = $request->user();

        $notifications = $user->notifications()->paginate(self::PER_PAGE)->withQueryString();

        // Yalnizca bu sayfada gosterilen okunmamislar okundu olur; vurgu icin kimlikleri gorunume gecirilir.
        $unreadIds = $notifications->getCollection()->whereNull('read_at')->pluck('id')->all();

        if ($unreadIds !== []) {
            $user->unreadNotifications()->whereIn('id', $unreadIds)->update(['read_at' => now()]);
        }

        // Yan menu sayaci istek basinda hesaplandi; bu sayfada guncel degeri goster.
        ViewFacade::share('unreadNotificationCount', $user->unreadNotifications()->count());

        return view('notifications.index', compact('notifications', 'unreadIds'));
    }
}
