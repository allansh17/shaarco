# Image optimization (storefront)

Makes homepage / product pages load much faster on phones by serving small WebP
(or JPEG) copies of uploads. **Original files are never changed or deleted.**

## One-time deploy (after merging this PR)

On the server (as the usual deploy user), from the site root:

```bash
cd /var/www/html          # or wherever the Laravel app lives
git pull
composer install --no-dev --optimize-autoloader
```

Check PHP can resize images (needed once):

```bash
php -r 'exit(function_exists("imagewebp") || function_exists("imagejpeg") ? 0 : 1);'
```

- Exit code `0` = OK.
- If it fails, install GD for your PHP version, e.g. `sudo apt install php8.1-gd`
  then restart PHP-FPM/Apache. Prefer a build with WebP (`imagewebp`); otherwise
  the site falls back to JPEG variants automatically.

Generate optimized copies for all existing uploads (safe to re-run; skips done files):

```bash
php artisan images:optimize
```

Optional: limit to one folder first, e.g.

```bash
php artisan images:optimize --path=Brands
php artisan images:optimize --path=product/product_image
```

No Apache restart is required for the `.htaccess` cache headers (they apply on
the next request). If you use nginx instead of Apache, add the image cache
block from `deploy/nginx-shaar.ps.example.conf` and reload nginx.

New admin uploads build variants automatically.

## How to revert

1. Redeploy the previous git commit (`git checkout` / `git pull` of the old tag).
2. Optional cleanup only (not required to restore the site):
   `find public/uploads -type d -name optimized -prune -exec rm -rf {} +`
3. Originals under `public/uploads/` are untouched, so pages keep working even
   if you only remove the `optimized/` folders.

## Notes

- Variants live beside each original: `public/uploads/.../optimized/<name>.thumb.<hash>.webp`
- Filenames include a hash of the original’s size/mtime, so browser caching is safe
  when an image is replaced.
- If a variant is missing, the page falls back to the original URL (nothing breaks).
