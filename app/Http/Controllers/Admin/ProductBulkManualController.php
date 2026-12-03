<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiReceivedBrand;
use App\Models\Category;
use App\Models\Product;
use App\Services\MediaStorageService;
use App\Services\ProductLogoService;
use App\Services\ProductPurchaseExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class ProductBulkManualController extends Controller
{
    public function __construct(
        private ProductLogoService $logoService,
        private MediaStorageService $media,
        private ProductPurchaseExpenseService $purchaseExpenses,
    ) {}

    public function create(): View
    {
        return view('admin.products.bulk-manual', [
            'categories' => Category::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name', 'channel']),
            'brands' => $this->brandOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $samePrice = $request->boolean('same_price');

        $rules = [
            'brand' => 'nullable|string|max:120',
            'brand_select' => 'nullable|string|max:120',
            'brand_custom' => 'nullable|string|max:120',
            'ecommerce_category_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $exists = Category::query()
                        ->where('is_active', true)
                        ->whereKey((int) $value)
                        ->exists();
                    if (! $exists) {
                        $fail('Select a valid product category.');
                    }
                },
            ],
            'sizes' => 'nullable|string|max:2000',
            'hashtags' => 'nullable|string|max:2000',
            'stock' => 'nullable|integer|min:0',
            'images' => 'required|array|min:1',
            'images.*' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:10240',
            'same_price' => 'nullable',
            'go_live' => 'nullable',
            'process_indices' => 'nullable|array',
            'process_indices.*' => 'integer|min:0',
        ];

        if ($samePrice) {
            $rules['common_title'] = 'nullable|string|max:255';
            $rules['common_price'] = 'required|numeric|min:1';
            $rules['common_purchase_price'] = 'nullable|numeric|min:0';
        } else {
            $rules['items'] = 'required|array|min:1';
            $rules['items.*.title'] = 'nullable|string|max:255';
            $rules['items.*.price'] = 'required|numeric|min:1';
            $rules['items.*.purchase_price'] = 'nullable|numeric|min:0';
        }

        $validated = $request->validate($rules);
        $images = $request->file('images') ?? [];
        $processIndices = $validated['process_indices'] ?? null;

        if (is_array($processIndices) && count($processIndices) > 0) {
            $indices = array_values(array_unique(array_map('intval', $processIndices)));
        } elseif ($samePrice) {
            $indices = array_keys($images);
        } else {
            $indices = array_keys($validated['items'] ?? []);
        }

        $sizesRaw = trim((string) ($validated['sizes'] ?? ''));
        $hashtagsRaw = trim((string) ($validated['hashtags'] ?? ''));
        $sizes = $this->parseSizes($sizesRaw !== '' ? $sizesRaw : null);
        $stock = (int) ($validated['stock'] ?? 100);
        $goLive = $request->boolean('go_live');
        $brand = $this->resolveBrandInput($request);
        $created = [];

        DB::beginTransaction();
        try {
            foreach ($indices as $index) {
                $imageFile = $images[$index] ?? null;
                if (! $imageFile) {
                    continue;
                }

                if ($samePrice) {
                    $title = trim((string) ($validated['common_title'] ?? ''));
                    $price = (float) $validated['common_price'];
                    $purchase = isset($validated['common_purchase_price']) && $validated['common_purchase_price'] !== null && $validated['common_purchase_price'] !== ''
                        ? (float) $validated['common_purchase_price']
                        : null;
                } else {
                    $item = $validated['items'][$index] ?? [];
                    $title = trim((string) ($item['title'] ?? ''));
                    $price = (float) ($item['price'] ?? 0);
                    $purchase = isset($item['purchase_price']) && $item['purchase_price'] !== null && $item['purchase_price'] !== ''
                        ? (float) $item['purchase_price']
                        : null;
                }

                if ($price <= 0) {
                    continue;
                }

                $originalPath = $this->media->storeUpload($imageFile, 'products/originals');
                $processedPath = $this->logoService->applyLogoToReceivedItem(
                    $originalPath,
                    null,
                    $price,
                    $brand !== '' ? $brand : null,
                    $hashtagsRaw !== '' ? $hashtagsRaw : null,
                    $sizesRaw !== '' ? $sizesRaw : null,
                );

                $name = $this->buildProductName($brand, $title, $index);
                $slug = $this->uniqueSlug($name);

                $product = Product::create([
                    'category_id' => $validated['ecommerce_category_id'],
                    'slug' => $slug,
                    'name' => $name,
                    'brand' => $brand !== '' ? $brand : null,
                    'price' => $price,
                    'purchase_price' => $purchase !== null && $purchase > 0 ? $purchase : null,
                    'image' => $processedPath,
                    'images' => [$processedPath],
                    'sizes' => $sizes,
                    'stock' => $stock > 0 ? $stock : 100,
                    'is_active' => $goLive,
                    'is_manual' => true,
                    'source' => Product::SOURCE_QUICK,
                    'is_new_arrival' => true,
                    'short_description' => 'Manual BDT '.number_format($price, 0, '.', ','),
                ]);

                $this->purchaseExpenses->recordForNewProduct($product);
                $created[] = $product;
            }

            if ($created === []) {
                DB::rollBack();

                return back()
                    ->with('error', 'No products created. Check images and BDT price.')
                    ->withInput();
            }

            DB::commit();

            return redirect()
                ->route('admin.products.bulk-manual.create')
                ->with('success', count($created).' product(s) added successfully.')
                ->with('bulk_products', collect($created)->map(fn (Product $p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'price' => (float) $p->price,
                    'image' => $p->imageUrl(),
                ])->all());
        } catch (Throwable $e) {
            DB::rollBack();

            return back()
                ->with('error', 'Quick Upload failed: '.$e->getMessage())
                ->withInput();
        }
    }

    private function resolveBrandInput(Request $request): string
    {
        $select = trim((string) $request->input('brand_select', ''));

        if ($select === '__custom__') {
            return trim((string) $request->input('brand_custom', ''));
        }

        if ($select !== '') {
            return $select;
        }

        return trim((string) $request->input('brand', ''));
    }

    /** @return \Illuminate\Support\Collection<int, string> */
    private function brandOptions(): \Illuminate\Support\Collection
    {
        $fromProducts = Product::query()
            ->whereNotNull('brand')
            ->where('brand', '!=', '')
            ->distinct()
            ->orderBy('brand')
            ->pluck('brand');

        $fromApiBrands = ApiReceivedBrand::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name');

        return $fromProducts
            ->merge($fromApiBrands)
            ->map(fn ($brand) => trim((string) $brand))
            ->filter()
            ->unique()
            ->sort()
            ->values();
    }

    private function buildProductName(string $brand, string $title, int $index): string
    {
        $parts = array_filter([
            $brand !== '' ? $brand : null,
            $title !== '' ? $title : null,
        ]);

        $base = trim(implode(' ', $parts));

        if ($base === '') {
            $base = 'Product '.($index + 1);
        }

        return $base;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $i = 1;

        while (Product::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }

    /** @return array<int, string> */
    private function parseSizes(?string $raw): array
    {
        if (! filled($raw)) {
            return [];
        }

        return collect(preg_split('/[\r\n,]+/', $raw) ?: [])
            ->map(fn ($s) => trim((string) $s))
            ->filter()
            ->values()
            ->all();
    }
}
