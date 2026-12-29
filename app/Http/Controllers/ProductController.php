<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Services\ProductStore;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function __construct(private readonly ProductStore $products) {}

    public function index(): View
    {
        return view('products.index', ['payload' => $this->payload()]);
    }

    public function list(): JsonResponse
    {
        return response()->json($this->payload());
    }

    public function store(ProductRequest $request): JsonResponse
    {
        $this->products->create($request->validated());

        return response()->json($this->payload(), 201);
    }

    public function update(ProductRequest $request, string $id): JsonResponse
    {
        abort_if($this->products->update($id, $request->validated()) === null, 404, 'Product not found.');

        return response()->json($this->payload());
    }

    private function payload(): array
    {
        $grandTotalCents = 0;

        $products = array_map(function (array $product) use (&$grandTotalCents) {
            $totalCents = (int) round($product['price'] * 100) * $product['quantity'];
            $grandTotalCents += $totalCents;

            return [...$product, 'total_value' => $totalCents / 100];
        }, $this->products->all());

        return [
            'products' => $products,
            'grand_total' => $grandTotalCents / 100,
        ];
    }
}
