<?php

namespace App\Console\Commands;

use App\Services\MobileThumbService;
use Illuminate\Console\Command;

class WarmMobileThumbs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'mobile:warm-thumbs';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Pre-generate cached mobile catalog thumbnails under storage/app/mobile-thumbs (optional; thumbs also generate on first request)';

    /** @var MobileThumbService */
    protected $thumbs;

    public function __construct(MobileThumbService $thumbs)
    {
        parent::__construct();
        $this->thumbs = $thumbs;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $paths = $this->thumbs->catalogImageRelativePaths();
        $total = count($paths);

        if ($total === 0) {
            $this->info('No active catalog images found.');

            return 0;
        }

        $this->info("Warming {$total} catalog image thumbnail(s)...");

        $generated = 0;
        $cached = 0;
        $missing = 0;
        $failed = 0;

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        foreach ($paths as $relative) {
            $source = $this->thumbs->resolveSourcePath($relative);
            if ($source === null) {
                $missing++;
                $bar->advance();
                continue;
            }

            $cachePath = $this->thumbs->cachePathFor($source);
            $already = is_file($cachePath) && filesize($cachePath) > 0;

            $result = $this->thumbs->ensureThumbnail($source);
            if ($result === null) {
                $failed++;
            } elseif ($already) {
                $cached++;
            } else {
                $generated++;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->line('');
        $this->info("Done. generated={$generated} already_cached={$cached} missing={$missing} failed={$failed}");
        $this->line('Cache directory: ' . $this->thumbs->cacheDirectory());

        return 0;
    }
}
