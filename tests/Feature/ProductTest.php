<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Tests\TestCase;

class ProductTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        parent::setUp();

        $this->path = sys_get_temp_dir().'/products-'.uniqid().'.json';
        config(['products.path' => $this->path]);
    }

    protected function tearDown(): void
    {
        @unlink($this->path);

        parent::tearDown();
    }

    public function test_page_renders_the_form(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Product name')
            ->assertSee('Quantity in stock')
            ->assertSee('Price per item');
    }

    public function test_submitted_product_is_saved_as_valid_json(): void
    {
        $this->postJson('/products', ['name' => 'Widget', 'quantity' => 3, 'price' => '19.99'])
            ->assertCreated()
            ->assertJsonPath('products.0.name', 'Widget')
            ->assertJsonPath('products.0.total_value', 59.97)
            ->assertJsonPath('grand_total', 59.97);

        $saved = json_decode(file_get_contents($this->path), true, flags: JSON_THROW_ON_ERROR);

        $this->assertCount(1, $saved);
        $this->assertSame('Widget', $saved[0]['name']);
        $this->assertSame(3, $saved[0]['quantity']);
        $this->assertSame(19.99, $saved[0]['price']);
        $this->assertArrayHasKey('submitted_at', $saved[0]);
    }

    public function test_products_are_ordered_by_submission_time_and_summed(): void
    {
        Carbon::setTestNow('2026-01-01 10:00:00');
        $this->postJson('/products', ['name' => 'First', 'quantity' => 2, 'price' => 0.1])->assertCreated();

        Carbon::setTestNow('2026-01-01 11:00:00');
        $this->postJson('/products', ['name' => 'Second', 'quantity' => 1, 'price' => 0.2])->assertCreated();

        $this->getJson('/products')
            ->assertOk()
            ->assertJsonPath('products.0.name', 'First')
            ->assertJsonPath('products.1.name', 'Second')
            ->assertJsonPath('grand_total', 0.4);
    }

    public function test_product_can_be_edited(): void
    {
        $id = $this->postJson('/products', ['name' => 'Widget', 'quantity' => 1, 'price' => 5])
            ->json('products.0.id');
        $submittedAt = $this->getJson('/products')->json('products.0.submitted_at');

        $this->putJson("/products/{$id}", ['name' => 'Gadget', 'quantity' => 4, 'price' => 2.5])
            ->assertOk()
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.name', 'Gadget')
            ->assertJsonPath('products.0.submitted_at', $submittedAt)
            ->assertJsonPath('products.0.total_value', 10)
            ->assertJsonPath('grand_total', 10);
    }

    public function test_editing_an_unknown_product_returns_404(): void
    {
        $this->putJson('/products/missing', ['name' => 'Gadget', 'quantity' => 4, 'price' => 2.5])
            ->assertNotFound();
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->postJson('/products', ['name' => '', 'quantity' => -1, 'price' => 'abc'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'quantity', 'price']);

        $this->assertFileDoesNotExist($this->path);
    }
}
