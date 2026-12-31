<?php

namespace App\Console\Commands;

use App\Http\Middleware\SetLocale;
use App\Models\WaitlistEntry;
use App\Services\WaitlistNotifier;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class ExpireWaitlistOffers extends Command
{
    protected $signature = 'waitlist:expire';

    protected $description = 'Suresi dolan bekleme listesi tekliflerini kapatir ve sirayi sonraki hastaya gecirir';

    public function handle(): int
    {
        // Zamanlanmis komut bir web istegi degildir; e-postalar sitenin varsayilan dilinde olusturulur.
        app()->setLocale(SetLocale::DEFAULT_LOCALE);

        $expired = 0;
        $passedOn = 0;

        foreach (WaitlistEntry::where('status', 'notified')->get() as $entry) {
            if (! WaitlistNotifier::offerExpired($entry)) {
                continue;
            }

            $slot = $entry->freed_slot_at ? Carbon::parse($entry->freed_slot_at) : null;
            $entry->update(['status' => 'cancelled']);
            $expired++;

            if ($slot && WaitlistNotifier::notifyNext((int) $entry->doctor_id, $slot)) {
                $passedOn++;
            }
        }

        $this->info("Suresi dolan teklif: {$expired} | siradaki hastaya aktarilan: {$passedOn}");

        return self::SUCCESS;
    }
}
