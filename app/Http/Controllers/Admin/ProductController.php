<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $categories = Category::all();
        $query = Product::with(['category', 'sizeStocks'])->withCount('transactionDetails')->latest('id');
        $search = trim((string) $request->input('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhereHas('category', function ($cq) use ($search) {
                        $cq->where('category_name', 'like', "%{$search}%");
                    });
            });
        }
        $category = $request->input('category', '');
        if ($category !== '' && ctype_digit((string) $category)) {
            $query->where('category_id', (int) $category);
        } else {
            $category = '';
        }
        $products = $query->paginate(20)->withQueryString();
        $filters = ['q' => $search, 'category' => (string) $category];
        if ($request->ajax()) {
            return response()->json([
                'html' => view('pages.admin.products._table', compact('products'))->render(),
                'total' => $products->total(),
            ]);
        }

        return view('pages.admin.products.index', compact('categories', 'products', 'filters'));
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $images = $this->handleUploadedImages($request, $validated['title']);

        $validated['image'] = ! empty($images) ? json_encode($images) : null;
        [$sizeJson, $totalStock, $rows] = $this->extractSizeStocks($request);
        $validated['size'] = $sizeJson;
        $validated['stock'] = $totalStock;
        unset($validated['size_stocks'], $validated['size_stock_total']);

        $product = Product::create($validated);
        $this->syncSizeStocks($product, $rows);

        return redirect()->route('admin.products.index')->with('success', 'Product created successfully.');
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();
        $images = $this->handleUploadedImages($request, $validated['title'], $product);

        $validated['image'] = ! empty($images) ? json_encode(array_values($images)) : null;
        [$sizeJson, $totalStock, $rows] = $this->extractSizeStocks($request, $product);
        $validated['size'] = $sizeJson;
        $validated['stock'] = $totalStock;
        unset($validated['size_stocks'], $validated['size_stock_total']);

        $product->update($validated);
        $this->syncSizeStocks($product, $rows);

        return redirect()->route('admin.products.index')->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->transactionDetails()->exists()) {
            return redirect()->route('admin.products.index')
                ->with('error', 'Produk tidak bisa dihapus karena sudah memiliki riwayat transaksi. Arsipkan/nonaktifkan produk ini agar riwayat order tetap aman.');
        }

        foreach ($this->existingImages($product) as $oldImage) {
            if ($oldImage && Storage::exists('public/products/'.$oldImage)) {
                Storage::delete('public/products/'.$oldImage);
            }
        }

        // Hapus data terkait non-transaksional saja.
        $product->reviews()->delete();
        \App\Models\Cart::where('product_id', $product->id)->delete();
        $product->sizeStocks()->delete();

        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product deleted successfully.');
    }

    /**
     * Upload foto produk baru (maks 3), hapus foto lama yang diganti/deleted-flagged,
     * kembalikan daftar nama file akhir. Digrantisasi untuk store & update.
     */
    private function handleUploadedImages(ProductRequest $request, string $title, ?Product $existing = null): array
    {
        $images = [];
        $oldImages = $existing ? $this->existingImages($existing) : [];

        foreach (['image1', 'image2', 'image3'] as $index => $imageField) {
            if ($request->hasFile($imageField)) {
                if (isset($oldImages[$index]) && Storage::exists('public/products/'.$oldImages[$index])) {
                    Storage::delete('public/products/'.$oldImages[$index]);
                }

                $image = $request->file($imageField);
                $imageName = $this->generateImageName($image, $title, $index + 1);
                $image->storeAs('public/products', $imageName);
                $images[] = $imageName;
            } elseif ($request->filled('delete_image'.($index + 1))) {
                $imageToDelete = basename((string) $request->input('delete_image'.($index + 1)));
                if ($imageToDelete !== '' && in_array($imageToDelete, $oldImages, true) && Storage::exists('public/products/'.$imageToDelete)) {
                    Storage::delete('public/products/'.$imageToDelete);
                }
            } elseif (isset($oldImages[$index])) {
                // Foto lama tetap dipakai
                $images[] = $oldImages[$index];
            }
        }

        return $images;
    }

    /**
     * Decode kolom image produk (JSON string / array) ke daftar nama file.
     */
    private function existingImages(Product $product): array
    {
        if (! $product->image) {
            return [];
        }

        return is_string($product->image)
            ? (array) (json_decode($product->image, true) ?: [])
            : (array) $product->image;
    }

    /**
     * Nama file unik: {slug-title}-{random}-{index}.{ext}
     */
    private function generateImageName($image, string $title, int $index): string
    {
        $titleSlug = Str::slug($title);
        $random = Str::random(8);

        return $titleSlug.'-'.$random.'-'.$index.'.'.$image->getClientOriginalExtension();
    }

    /**
     * Extract size/stock payload from request based on category size_type.
     * Returns [sizeJson, totalStock, rows].
     */
    private function extractSizeStocks(ProductRequest $request, ?Product $existing = null): array
    {
        $category = Category::find($request->input('category_id'));
        $type = $category?->size_type ?? 'letter';

        if ($type === 'none') {
            $stock = max(0, (int) $request->input('size_stock_total', $request->input('stock', 0)));

            return [null, $stock, [['size' => null, 'stock' => $stock]]];
        }

        $rows = [];
        $sizeStocks = $request->input('size_stocks', []);
        if (is_array($sizeStocks)) {
            foreach ($sizeStocks as $size => $stock) {
                $size = trim((string) $size);
                if ($size === '' || $size === '__none__') {
                    continue;
                }
                $rows[] = ['size' => $size, 'stock' => max(0, (int) $stock)];
            }
        }

        // Backward compat: old form submitted `size[]` + single `stock`
        if (empty($rows) && is_array($request->input('size'))) {
            $sizes = array_values(array_filter(array_map(fn ($v) => trim((string) $v), $request->input('size', [])), fn ($v) => $v !== ''));
            $total = max(0, (int) $request->input('stock', 0));
            $n = count($sizes);
            if ($n > 0) {
                $base = intdiv($total, $n);
                $rem = $total - ($base * $n);
                foreach ($sizes as $i => $sz) {
                    $rows[] = ['size' => $sz, 'stock' => $base + ($i === 0 ? $rem : 0)];
                }
            }
        }

        // Keep existing rows if nothing posted (safety)
        if (empty($rows) && $existing) {
            $existingRows = $existing->sizeStocks()->get();
            if ($existingRows->count() > 0) {
                $rows = $existingRows->map(fn ($r) => ['size' => $r->size, 'stock' => (int) $r->stock])->all();
            }
        }

        if (empty($rows)) {
            // Legacy payload compatibility (old tests/clients): no new size fields posted.
            $isNewSizePayload = $request->has('size_stocks') || $request->has('size_stock_total') || $request->has('size_mode');
            if (! $isNewSizePayload) {
                $total = max(0, (int) $request->input('stock', 0));

                return [null, $total, [['size' => null, 'stock' => $total]]];
            }
            throw \Illuminate\Validation\ValidationException::withMessages([
                'size_stocks' => 'Minimal satu ukuran harus dipilih untuk kategori ini.',
            ]);
        }

        $sizes = array_values(array_map(fn ($r) => (string) $r['size'], $rows));
        $total = array_sum(array_map(fn ($r) => (int) $r['stock'], $rows));

        return [json_encode($sizes), (int) $total, $rows];
    }

    private function syncSizeStocks(Product $product, array $rows): void
    {
        $keepSizes = [];
        foreach ($rows as $row) {
            $size = $row['size'] !== null ? (string) $row['size'] : null;
            $keepSizes[] = $size;
            \App\Models\ProductSizeStock::updateOrCreate(
                ['product_id' => $product->id, 'size' => $size],
                ['stock' => max(0, (int) $row['stock'])]
            );
        }
        // delete removed sizes
        $query = \App\Models\ProductSizeStock::where('product_id', $product->id);
        $nullKept = in_array(null, $keepSizes, true);
        $nonNull = array_values(array_filter($keepSizes, fn ($v) => $v !== null));
        if ($nullKept) {
            $query->whereNotNull('size');
        } else {
            $query->where(function ($q) use ($nonNull) {
                $q->whereNull('size');
                if (! empty($nonNull)) {
                    $q->orWhereNotIn('size', $nonNull);
                } else {
                    $q->orWhereNotNull('size');
                } // will delete all
            });
        }
        // simpler: delete rows not in keep list
        $all = \App\Models\ProductSizeStock::where('product_id', $product->id)->get();
        foreach ($all as $r) {
            $found = false;
            foreach ($rows as $row) {
                $s = $row['size'] !== null ? (string) $row['size'] : null;
                if (($r->size === null && $s === null) || ($r->size !== null && $s !== null && (string) $r->size === $s)) {
                    $found = true;
                    break;
                }
            }
            if (! $found) {
                $r->delete();
            }
        }

        $product->syncAggregateStock();
    }
}
