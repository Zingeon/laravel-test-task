<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RuntimeException;

class ProductStore
{
    public function __construct(private readonly string $path) {}

    public function all(): array
    {
        if (! is_file($this->path)) {
            return [];
        }

        $handle = fopen($this->path, 'r');

        if ($handle === false || ! flock($handle, LOCK_SH)) {
            throw new RuntimeException("Unable to open or lock [{$this->path}].");
        }

        try {
            return $this->sort($this->decode(stream_get_contents($handle)));
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public function create(array $data): array
    {
        $product = [
            'id' => (string) Str::uuid(),
            ...$this->attributes($data),
            'submitted_at' => Carbon::now()->toIso8601String(),
        ];

        $this->mutate(function (array $products) use ($product) {
            $products[] = $product;

            return $products;
        });

        return $product;
    }

    public function update(string $id, array $data): ?array
    {
        $updated = null;

        $this->mutate(function (array $products) use ($id, $data, &$updated) {
            foreach ($products as $index => $product) {
                if ($product['id'] === $id) {
                    $updated = $products[$index] = [...$product, ...$this->attributes($data)];
                }
            }

            return $products;
        });

        return $updated;
    }

    private function attributes(array $data): array
    {
        return [
            'name' => (string) $data['name'],
            'quantity' => (int) $data['quantity'],
            'price' => round((float) $data['price'], 2),
        ];
    }

    private function mutate(callable $callback): void
    {
        $directory = dirname($this->path);

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $handle = fopen($this->path, 'c+');

        if ($handle === false || ! flock($handle, LOCK_EX)) {
            throw new RuntimeException("Unable to open or lock [{$this->path}].");
        }

        try {
            $products = $this->sort($callback($this->decode(stream_get_contents($handle))));
            $json = json_encode(
                $products,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );

            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, $json);
            fflush($handle);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function decode(string|false $contents): array
    {
        if ($contents === false || trim($contents) === '') {
            return [];
        }

        $products = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);

        return is_array($products) ? array_values($products) : [];
    }

    private function sort(array $products): array
    {
        usort($products, fn (array $a, array $b) => strtotime($a['submitted_at']) <=> strtotime($b['submitted_at']));

        return $products;
    }
}
