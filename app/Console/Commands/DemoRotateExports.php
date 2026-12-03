<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

#[Signature('demo:rotate-exports {--keep=7 : Number of newest export files to keep}')]
#[Description('Sample task: delete old export files from storage/app/exports')]
class DemoRotateExports extends Command
{
    public function handle(): int
    {
        $directory = storage_path('app/exports');
        File::ensureDirectoryExists($directory);

        $files = collect(File::files($directory))
            ->sortByDesc(fn ($file) => $file->getMTime())
            ->values();

        $old = $files->slice((int) $this->option('keep'));
        $old->each(fn ($file) => File::delete($file->getPathname()));

        $this->line("Removed {$old->count()} of {$files->count()} export files.");

        return self::SUCCESS;
    }
}
