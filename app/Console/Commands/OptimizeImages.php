<?php

namespace App\Console\Commands;

use App\Services\ImageOptimizeService;
use Illuminate\Console\Command;

class OptimizeImages extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'images:optimize
                            {--force : Rebuild variants even when they already exist}
                            {--path= : Limit to one folder under public/uploads (e.g. Brands or product/product_image)}
                            {--limit=0 : Process at most N source images (0 = no limit)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate resized/compressed WebP (or JPEG) variants next to uploads without modifying originals';

    /** @var ImageOptimizeService */
    protected $optimizer;

    public function __construct(ImageOptimizeService $optimizer)
    {
        parent::__construct();
        $this->optimizer = $optimizer;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        if (!$this->optimizer->canProcess()) {
            $this->error('PHP GD is required (with JPEG and preferably WebP). Install php-gd and retry.');

            return 1;
        }

        $force = (bool) $this->option('force');
        $onlyPath = $this->option('path');
        $limit = (int) $this->option('limit');

        $this->info('Scanning uploads for images to optimize...');
        $this->line('WebP encode: ' . ($this->optimizer->prefersWebp() ? 'yes' : 'no (JPEG fallback)'));

        $paths = $this->optimizer->discoverRelativePaths(is_string($onlyPath) ? $onlyPath : null);
        $total = count($paths);

        if ($limit > 0 && $total > $limit) {
            $paths = array_slice($paths, 0, $limit);
            $total = count($paths);
            $this->warn("Limited to first {$total} image(s) via --limit.");
        }

        if ($total === 0) {
            $this->info('No images found to optimize.');

            return 0;
        }

        $this->info("Processing {$total} source image(s)...");

        $generated = 0;
        $skipped = 0;
        $failed = 0;

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        foreach ($paths as $relative) {
            $result = $this->optimizer->optimizeRelative($relative, $force);
            $generated += count($result['generated']);
            $skipped += count($result['skipped']);
            $failed += count($result['failed']);

            if (!empty($result['failed'])) {
                foreach ($result['failed'] as $failPath) {
                    $this->output->writeln('');
                    $this->warn('Failed: ' . $failPath);
                }
            }

            $bar->advance();
        }

        $bar->finish();
        $this->line('');
        $this->info("Done. generated={$generated} skipped={$skipped} failed={$failed}");
        $this->line('Originals were not modified. Variants live under each folder\'s optimized/ subfolder.');
        $this->line('Safe to re-run anytime (skips finished files unless --force).');

        return $failed > 0 && $generated === 0 ? 1 : 0;
    }
}
