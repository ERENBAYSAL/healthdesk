<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PruneOldRecords extends Command
{
    protected $signature = 'healthdesk:prune';

    protected $description = 'Delete old read notifications and expired audit log entries (see config/housekeeping.php)';

    public function handle(): int
    {
        $readDays = max(1, (int) config('housekeeping.notifications_read_days'));
        $unreadDays = max(1, (int) config('housekeeping.notifications_unread_days'));
        $auditDays = max(1, (int) config('housekeeping.audit_days'));

        $read = DB::table('notifications')
            ->whereNotNull('read_at')
            ->where('read_at', '<', now()->subDays($readDays))
            ->delete();

        $unread = DB::table('notifications')
            ->whereNull('read_at')
            ->where('created_at', '<', now()->subDays($unreadDays))
            ->delete();

        // Denetim kayitlari modelden silinemez; suresi dolanlar yalnizca bu komutla temizlenir.
        $audit = DB::table('audit_logs')
            ->where('created_at', '<', now()->subDays($auditDays))
            ->delete();

        $summary = "Deleted {$read} read and {$unread} unread notification(s), {$audit} audit log entr" . ($audit === 1 ? 'y' : 'ies') . '.';

        $this->info($summary);
        Log::info('healthdesk:prune - ' . $summary);

        return self::SUCCESS;
    }
}
