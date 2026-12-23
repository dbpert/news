<?php

namespace App\Console\Commands;

use App\Support\LynceusGate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class LynceusPublishAssetsCommand extends Command
{
    protected $signature = 'news:lynceus-publish-assets';

    protected $description = 'Copy Lynceus gate JS into public/assets/js for static servers';

    public function handle(): int
    {
        $source = null;
        foreach (glob(LynceusGate::rootPath().'/*/assets/js') ?: [] as $candidate) {
            if (is_dir($candidate)) {
                $source = $candidate;
                break;
            }
        }

        if ($source === null) {
            $this->error('Gate JS not found under '.LynceusGate::rootPath().'/{slug}/assets/js');

            return self::FAILURE;
        }

        $target = public_path('assets/js');
        File::ensureDirectoryExists($target);
        File::copyDirectory($source, $target);
        $this->info("Published Lynceus JS from {$source} to {$target}");

        return self::SUCCESS;
    }
}
