<?php

namespace App\Console\Commands;

use App\Models\LabResult;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MoveLabReportsToPrivate extends Command
{
    protected $signature = 'lab-reports:make-private';

    protected $description = 'Laboratuvar PDF raporlarini herkese acik diskten ozel diske tasir (veri silmez, tekrar calistirilabilir)';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');

        $moved = 0;
        $already = 0;
        $dupes = 0;
        $problems = [];

        foreach (LabResult::whereNotNull('file_path')->get(['id', 'file_path']) as $lab) {
            $path = $lab->file_path;

            if ($private->exists($path)) {
                $already++;
                if ($public->exists($path)) {
                    $public->delete($path);
                    $dupes++;
                }

                continue;
            }

            if ($public->exists($path)) {
                $private->put($path, $public->get($path));
                if ($private->exists($path)) {
                    $public->delete($path);
                    $moved++;
                } else {
                    $problems[] = "#{$lab->id} kopyalanamadi: {$path}";
                }

                continue;
            }

            $problems[] = "#{$lab->id} dosya bulunamadi: {$path}";
        }

        // Veritabaninda hic bagli olmayip herkese acik kalmis dosyalar da ozel diske alinir.
        $orphans = 0;
        foreach ($public->allFiles('lab-reports') as $file) {
            if (! $private->exists($file)) {
                $private->put($file, $public->get($file));
            }
            if ($private->exists($file)) {
                $public->delete($file);
                $orphans++;
            }
        }

        $this->info("Tasinan: {$moved} | zaten ozel diskte: {$already} | cift kopya silinen: {$dupes} | bagli olmayan tasinan: {$orphans}");
        foreach ($problems as $problem) {
            $this->warn($problem);
        }

        return self::SUCCESS;
    }
}
