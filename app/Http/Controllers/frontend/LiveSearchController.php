<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LiveSearchController extends Controller
{
    private const LIMIT = 7;

    public function suggest(Request $request)
    {
        $raw = (string) $request->query('q', '');
        $query = trim($raw);

        if ($query === '' || !$this->shouldSearch($query)) {
            return response()->json([
                'query' => '',
                'total_hint_url' => url('/product-list'),
                'items' => [],
            ]);
        }

        $needle = mb_strtolower($query);
        $like = '%' . $this->escapeLike($query) . '%';

        $products = Product::query()
            ->where('status', '1')
            ->where(function ($builder) use ($like) {
                $builder->where('name', 'like', $like)
                    ->orWhere('code', 'like', $like);
            })
            ->select([
                'id',
                'name',
                'code',
                'product_image',
                'normal_price',
                'loyal_price',
                'wholesaler_price',
                'stock_status',
            ])
            ->orderByRaw(
                'CASE
                    WHEN LOWER(COALESCE(code, \'\')) = ? THEN 0
                    WHEN LOWER(COALESCE(code, \'\')) LIKE ? THEN 1
                    WHEN LOWER(COALESCE(name, \'\')) LIKE ? THEN 2
                    ELSE 3
                END',
                [$needle, $this->escapeLike($needle) . '%', $this->escapeLike($needle) . '%']
            )
            ->orderBy('id')
            ->limit(self::LIMIT)
            ->get();

        $items = $products->map(function (Product $product) {
            $price = $this->resolveStorefrontPrice($product);

            return [
                'id' => (int) $product->id,
                'name' => (string) ($product->name ?? ''),
                'code' => $product->code !== null && $product->code !== ''
                    ? (string) $product->code
                    : null,
                'image' => $this->productImageUrl($product->product_image),
                'price_display' => $this->formatPriceDisplay($price),
                'in_stock' => (string) $product->stock_status !== '0' && (int) $product->stock_status !== 0,
                'url' => route('productdetails', $product->id),
            ];
        })->values()->all();

        return response()->json([
            'query' => $query,
            'total_hint_url' => url('/product-list') . '?query=' . rawurlencode($query),
            'items' => $items,
        ]);
    }

    /**
     * Require at least 2 characters. Short numeric/code-looking queries of 2+ chars are allowed.
     */
    protected function shouldSearch(string $query): bool
    {
        $length = mb_strlen($query);

        if ($length >= 2) {
            return true;
        }

        return false;
    }

    protected function resolveStorefrontPrice(Product $product): ?float
    {
        // Mirror storefront cards: guests + normal users see normal_price;
        // loyal / wholesaler see their tier price when logged in via local guard.
        if (Auth::guard('local')->check()) {
            $user = Auth::guard('local')->user();
            $type = $user->user_type ?? null;

            if ($type === 'loyal') {
                return $this->nullableFloat($product->loyal_price);
            }

            if ($type === 'wholesaler') {
                return $this->nullableFloat($product->wholesaler_price);
            }
        }

        return $this->nullableFloat($product->normal_price);
    }

    protected function nullableFloat($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (float) $value;
    }

    /**
     * Match storefront product cards: raw numeric price string (no currency suffix).
     */
    protected function formatPriceDisplay(?float $price): ?string
    {
        if ($price === null) {
            return null;
        }

        if (floor($price) == $price) {
            return (string) (int) $price;
        }

        return rtrim(rtrim(number_format($price, 2, '.', ''), '0'), '.');
    }

    protected function productImageUrl($filename): ?string
    {
        if ($filename === null || $filename === '') {
            return null;
        }

        return optimized_upload_url('product/product_image/' . $filename, 'thumb');
    }

    protected function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
