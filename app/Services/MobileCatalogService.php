<?php

namespace App\Services;

use App\Models\Brands;
use App\Models\Category;
use App\Models\ListingImages;
use App\Models\Product;
use App\Models\SubCategory;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class MobileCatalogService
{
    public const VERSION = '1';

    /**
     * Salt baked into catalog_hash so clients re-sync when thumbnail URL shape changes.
     */
    public const CATALOG_SALT = 'mobile-thumbs-v1';

    /**
     * Build the full public storefront catalog payload.
     */
    public function buildCatalog(): array
    {
        $generatedAt = Carbon::now('UTC')->toIso8601String();
        $meta = $this->catalogMeta();

        $brands = $this->activeBrands()->map(function (Brands $brand) {
            return [
                'id' => (int) $brand->id,
                'name_en' => $this->localizedName($brand->name),
                'name_ar' => $this->localizedName($brand->name),
                'slug' => $brand->slug,
                'logo_url' => $this->absoluteUrl($brand->image ? 'uploads/Brands/' . $brand->image : null),
            ];
        })->values()->all();

        $categories = $this->activeCategories()->map(function (Category $category) {
            $brandId = $category->brands->first()->id ?? null;

            return [
                'id' => (int) $category->id,
                'name_en' => $this->localizedName($category->name),
                'name_ar' => $this->localizedName($category->name),
                'slug' => $category->slug,
                'brand_id' => $brandId !== null ? (int) $brandId : null,
                'image_url' => $this->absoluteUrl($category->image ? 'uploads/Category/' . $category->image : null),
            ];
        })->values()->all();

        $subcategories = $this->activeSubcategories()->map(function (SubCategory $subcategory) {
            return [
                'id' => (int) $subcategory->id,
                'name_en' => $this->localizedName($subcategory->name),
                'name_ar' => $this->localizedName($subcategory->name),
                'slug' => $subcategory->slug,
                'category_id' => $subcategory->category_id !== null ? (int) $subcategory->category_id : null,
            ];
        })->values()->all();

        $products = $this->mapProducts($this->activeProducts());

        return [
            'version' => self::VERSION,
            'generated_at' => $generatedAt,
            'catalog_hash' => $meta['catalog_hash'],
            'brands' => $brands,
            'categories' => $categories,
            'subcategories' => $subcategories,
            'products' => $products,
        ];
    }

    /**
     * Lightweight version payload for background sync checks.
     */
    public function buildVersionPayload(): array
    {
        $meta = $this->catalogMeta();

        return [
            'version' => self::VERSION,
            'catalog_hash' => $meta['catalog_hash'],
            'generated_at' => Carbon::now('UTC')->toIso8601String(),
            'product_count' => $meta['product_count'],
        ];
    }

    /**
     * Counts + latest updated_at values used for a deterministic catalog hash.
     */
    public function catalogMeta(): array
    {
        $brandStats = $this->tableStats(Brands::query()->where('status', '2'));
        $categoryStats = $this->tableStats(Category::query()->where('status', '2'));
        $subcategoryStats = $this->tableStats(SubCategory::query()->where('status', '2'));
        $productStats = $this->tableStats(Product::query()->where('status', '1'));

        $fingerprint = implode('|', [
            self::VERSION,
            self::CATALOG_SALT,
            'brands', $brandStats['count'], $brandStats['updated_at'],
            'categories', $categoryStats['count'], $categoryStats['updated_at'],
            'subcategories', $subcategoryStats['count'], $subcategoryStats['updated_at'],
            'products', $productStats['count'], $productStats['updated_at'],
        ]);

        return [
            'catalog_hash' => hash('sha256', $fingerprint),
            'product_count' => $productStats['count'],
            'brand_count' => $brandStats['count'],
            'category_count' => $categoryStats['count'],
            'subcategory_count' => $subcategoryStats['count'],
        ];
    }

    protected function activeBrands(): Collection
    {
        return Brands::query()
            ->where('status', '2')
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'image', 'updated_at']);
    }

    protected function activeCategories(): Collection
    {
        return Category::query()
            ->with(['brands' => function ($query) {
                $query->where('brands.status', '2')->orderBy('brands.id');
            }])
            ->where('status', '2')
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'image', 'updated_at']);
    }

    protected function activeSubcategories(): Collection
    {
        return SubCategory::query()
            ->where('status', '2')
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'category_id', 'updated_at']);
    }

    protected function activeProducts(): Collection
    {
        return Product::query()
            ->where('status', '1')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get([
                'id',
                'slug',
                'name',
                'overview',
                'full_description',
                'code',
                'normal_price',
                'stock_status',
                'brands',
                'category_id',
                'subcategory_id',
                'product_image',
                'updated_at',
            ]);
    }

    protected function mapProducts(Collection $products): array
    {
        if ($products->isEmpty()) {
            return [];
        }

        $imagesByProduct = ListingImages::query()
            ->whereIn('product_id', $products->pluck('id'))
            ->orderBy('id')
            ->get(['product_id', 'list_image'])
            ->groupBy('product_id');

        return $products->map(function (Product $product) use ($imagesByProduct) {
            $gallery = collect($imagesByProduct->get($product->id, []))
                ->pluck('list_image')
                ->filter(function ($filename) {
                    return $filename && !$this->isVideoFilename($filename);
                })
                ->map(function ($filename) {
                    return $this->absoluteUrl('uploads/product/listing_images/' . $filename);
                })
                ->values()
                ->all();

            $sku = $product->code;

            return [
                'id' => (int) $product->id,
                'slug' => $product->slug,
                'url' => url('/productdetails/' . $product->id),
                'name_en' => $this->localizedName($product->name),
                'name_ar' => $this->localizedName($product->name),
                'short_description_en' => $this->localizedName($product->overview),
                'short_description_ar' => $this->localizedName($product->overview),
                'description_en' => $this->localizedName($product->full_description),
                'description_ar' => $this->localizedName($product->full_description),
                'sku' => $sku,
                'price' => $this->publicPrice($product->normal_price),
                'sale_price' => null,
                'in_stock' => (string) $product->stock_status === '1',
                'brand_id' => $this->firstId($product->brands),
                'category_id' => $this->firstId($product->category_id),
                'subcategory_id' => $this->firstId($product->subcategory_id),
                'thumbnail_url' => $this->absoluteUrl(
                    $product->product_image ? 'uploads/product/product_image/' . $product->product_image : null
                ),
                'image_urls' => $gallery,
                'updated_at' => optional($product->updated_at)->toIso8601String(),
            ];
        })->values()->all();
    }

    /**
     * Storefront catalog content is stored in a single bilingual-capable column.
     * Expose the same public value under both language keys for the mobile contract.
     */
    protected function localizedName($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    protected function publicPrice($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return round((float) $value, 2);
    }

    protected function firstId($value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return (int) $value;
        }

        $parts = array_values(array_filter(array_map('trim', explode(',', (string) $value)), function ($part) {
            return $part !== '' && is_numeric($part);
        }));

        return empty($parts) ? null : (int) $parts[0];
    }

    protected function absoluteUrl(?string $relativePath): ?string
    {
        if ($relativePath === null || trim($relativePath) === '') {
            return null;
        }

        $relativePath = str_replace('\\', '/', trim($relativePath));

        if (preg_match('#^https?://#i', $relativePath)) {
            return $relativePath;
        }

        $normalized = ltrim($relativePath, '/');

        // Local upload assets sync through the on-demand mobile thumbnail endpoint.
        if (stripos($normalized, 'uploads/') === 0) {
            $underUploads = substr($normalized, strlen('uploads/'));
            $encoded = implode('/', array_map('rawurlencode', explode('/', $underUploads)));

            return rtrim(config('app.url'), '/') . '/api/mobile/thumb/' . $encoded;
        }

        return rtrim(config('app.url'), '/') . '/' . $normalized;
    }

    protected function isVideoFilename(string $filename): bool
    {
        return (bool) preg_match('/\.(mp4|mov|webm|m4v)$/i', $filename);
    }

    protected function tableStats($query): array
    {
        $row = $query
            ->selectRaw('COUNT(*) as aggregate_count, MAX(updated_at) as latest_updated_at')
            ->first();

        return [
            'count' => (int) ($row->aggregate_count ?? 0),
            'updated_at' => $row->latest_updated_at ? Carbon::parse($row->latest_updated_at)->toIso8601String() : 'none',
        ];
    }
}
