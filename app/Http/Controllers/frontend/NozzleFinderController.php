<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\Brands;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NozzleFinderController extends Controller
{
    /** Sales WhatsApp used by product inquire buttons & cart summary. */
    public const STORE_WHATSAPP = '970592340012';

    private const PRODUCT_LIMIT = 8;

    /** Keywords that identify nozzle / pressure-washer related catalog items. */
    private const MATCH_KEYWORDS = [
        'nozzle',
        'spray tip',
        'orifice',
        'pressure washer',
        'jet tip',
        'spray nozzle',
        'فونية',
        'نوزل',
        'فوهة',
        'رأس',
        'غسيل ضغط',
        'مضخة ضغط',
        'ضغط عالي',
    ];

    public function index()
    {
        $brands = Brands::all();
        $categorys = Category::all();
        $storeWhatsapp = self::STORE_WHATSAPP;

        // Seed matching products for the default 200 Bar / 15 L/min · 25° case.
        $products = $this->matchProducts('045', '25045');

        return view('stc_products.nozzle_finder', compact(
            'brands',
            'categorys',
            'storeWhatsapp',
            'products'
        ));
    }

    /**
     * Lightweight JSON for live product matching after the client recalculates.
     * GET /nozzle-finder/products?size=045&code=25045
     */
    public function products(Request $request)
    {
        $size = preg_replace('/\D+/', '', (string) $request->query('size', ''));
        $code = preg_replace('/\D+/', '', (string) $request->query('code', ''));

        if (strlen($size) > 4) {
            $size = substr($size, -3);
        }

        $items = $this->matchProducts($size, $code)->map(function (array $row) {
            return $row;
        })->values()->all();

        return response()->json([
            'size' => $size,
            'code' => $code,
            'items' => $items,
        ]);
    }

    /**
     * Prefer products whose name/code contains the orifice stamp or 5-digit
     * industry code; fall back to general nozzle / pressure-washer keywords.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    protected function matchProducts(string $size, string $code)
    {
        $base = Product::query()
            ->where('status', '1')
            ->select([
                'id',
                'name',
                'code',
                'product_image',
                'normal_price',
                'loyal_price',
                'wholesaler_price',
                'stock_status',
            ]);

        $exact = collect();
        if ($size !== '' || $code !== '') {
            $exactQuery = (clone $base)->where(function ($builder) use ($size, $code) {
                if ($size !== '') {
                    $builder->orWhere('name', 'like', '%' . $this->escapeLike($size) . '%')
                        ->orWhere('code', 'like', '%' . $this->escapeLike($size) . '%');
                }
                if ($code !== '' && $code !== $size) {
                    $builder->orWhere('name', 'like', '%' . $this->escapeLike($code) . '%')
                        ->orWhere('code', 'like', '%' . $this->escapeLike($code) . '%');
                }
            });

            // Soft-rank: code/name containing the exact 5-digit industry code first.
            if ($code !== '') {
                $exactQuery->orderByRaw(
                    'CASE
                        WHEN COALESCE(code, \'\') LIKE ? THEN 0
                        WHEN COALESCE(name, \'\') LIKE ? THEN 1
                        WHEN COALESCE(code, \'\') LIKE ? THEN 2
                        WHEN COALESCE(name, \'\') LIKE ? THEN 3
                        ELSE 4
                    END',
                    [
                        '%' . $this->escapeLike($code) . '%',
                        '%' . $this->escapeLike($code) . '%',
                        '%' . $this->escapeLike($size) . '%',
                        '%' . $this->escapeLike($size) . '%',
                    ]
                );
            }

            $exact = $exactQuery->orderBy('id')->limit(self::PRODUCT_LIMIT)->get();
        }

        $results = $exact;

        if ($results->count() < self::PRODUCT_LIMIT) {
            $excludeIds = $results->pluck('id')->all();
            $keywordQuery = (clone $base)->where(function ($builder) {
                foreach (self::MATCH_KEYWORDS as $keyword) {
                    $like = '%' . $this->escapeLike($keyword) . '%';
                    $builder->orWhere('name', 'like', $like)
                        ->orWhere('code', 'like', $like);
                }
            });

            if (!empty($excludeIds)) {
                $keywordQuery->whereNotIn('id', $excludeIds);
            }

            $fallback = $keywordQuery
                ->orderBy('id')
                ->limit(self::PRODUCT_LIMIT - $results->count())
                ->get();

            $results = $results->concat($fallback);
        }

        return $results->map(function (Product $product) {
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
                'whatsapp_url' => $this->productWhatsappUrl($product),
            ];
        });
    }

    protected function resolveStorefrontPrice(Product $product): ?float
    {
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

        return asset('uploads/product/product_image/' . $filename);
    }

    protected function productWhatsappUrl(Product $product): string
    {
        $waText = __('shop.whatsapp_inquire') . "\n" . (string) ($product->name ?? '');
        $url = route('productdetails', $product->id);
        $shareUrl = $url . (str_contains($url, '?') ? '&' : '?') . 'share=1';
        $waText .= "\n" . $shareUrl;

        return 'https://wa.me/' . self::STORE_WHATSAPP . '?text=' . rawurlencode($waText);
    }

    protected function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
