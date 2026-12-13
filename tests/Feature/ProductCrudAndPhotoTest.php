<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductCrudAndPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_product_with_local_photo(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $category = Category::query()->create(['nama_kategori' => 'Minuman']);

        $this->actingAs($admin)->get('/products/create')->assertOk();

        $file = UploadedFile::fake()->image('teh.jpg', 400, 400);
        $response = $this->actingAs($admin)->post('/products', [
            'kode_sku' => 'FM-501',
            'nama' => 'Teh Uji',
            'category_id' => $category->id,
            'harga' => 6000,
            'satuan' => 'botol',
            'stok' => 15,
            'stok_minimum' => 5,
            'foto' => $file,
        ]);

        $product = Product::query()->where('kode_sku', 'FM-501')->firstOrFail();
        $response->assertRedirect(route('products.show', $product));
        $this->assertNotNull($product->foto_url);
        $this->assertStringStartsWith('/storage/products/', $product->foto_url);

        $oldPath = str_replace('/storage/', '', $product->foto_url);
        Storage::disk('public')->assertExists($oldPath);

        $newFile = UploadedFile::fake()->image('teh-baru.png', 400, 400);
        $this->actingAs($admin)->put("/products/{$product->id}", [
            'kode_sku' => 'FM-501',
            'nama' => 'Teh Uji Baru',
            'category_id' => $category->id,
            'harga' => 6500,
            'satuan' => 'botol',
            'stok' => 20,
            'stok_minimum' => 5,
            'foto' => $newFile,
        ])->assertRedirect(route('products.show', $product));

        $product->refresh();
        $this->assertSame('Teh Uji Baru', $product->nama);
        Storage::disk('public')->assertMissing($oldPath);

        $newPath = str_replace('/storage/', '', $product->foto_url);
        Storage::disk('public')->assertExists($newPath);

        $this->actingAs($admin)->delete("/products/{$product->id}")->assertRedirect('/products');
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        Storage::disk('public')->assertMissing($newPath);
    }

    public function test_admin_can_upload_product_photo_to_azure_blob_storage(): void
    {
        config([
            'services.azure_blob.driver' => 'azure',
            'services.azure_blob.account' => 'stfadilamart',
            'services.azure_blob.container' => 'product-photos',
            'services.azure_blob.key' => base64_encode(str_repeat('a', 32)),
            'services.azure_blob.sas_token' => null,
            'services.azure_blob.public_url' => null,
        ]);

        Http::fake([
            'https://stfadilamart.blob.core.windows.net/*' => Http::response('', 201),
        ]);

        $admin = User::factory()->admin()->create();
        $category = Category::query()->create(['nama_kategori' => 'Minuman']);
        $file = UploadedFile::fake()->image('kopi.jpg', 300, 300);

        $this->actingAs($admin)->post('/products', [
            'kode_sku' => 'FM-502',
            'nama' => 'Kopi Azure',
            'category_id' => $category->id,
            'harga' => 5000,
            'satuan' => 'sachet',
            'stok' => 30,
            'stok_minimum' => 5,
            'foto' => $file,
        ])->assertRedirect();

        $product = Product::query()->where('kode_sku', 'FM-502')->firstOrFail();
        $this->assertStringStartsWith('https://stfadilamart.blob.core.windows.net/product-photos/products/', $product->foto_url);

        Http::assertSent(function ($request) {
            return $request->method() === 'PUT'
                && $request->hasHeader('x-ms-blob-type', 'BlockBlob')
                && str_starts_with($request->header('Authorization')[0] ?? '', 'SharedKey stfadilamart:');
        });
    }

    public function test_staf_cannot_create_edit_product_or_manage_categories(): void
    {
        $staf = User::factory()->create(['role' => User::ROLE_STAF]);
        $category = Category::query()->create(['nama_kategori' => 'Minuman']);
        $product = Product::query()->create([
            'kode_sku' => 'FM-503',
            'nama' => 'Susu',
            'category_id' => $category->id,
            'harga' => 6500,
            'satuan' => 'kotak',
            'stok' => 10,
            'stok_minimum' => 5,
        ]);

        $this->actingAs($staf)->get("/products/{$product->id}")->assertOk()->assertSee('Susu');
        $this->actingAs($staf)->get('/products/create')->assertForbidden();
        $this->actingAs($staf)->post('/products', [])->assertForbidden();
        $this->actingAs($staf)->get("/products/{$product->id}/edit")->assertForbidden();
        $this->actingAs($staf)->put("/products/{$product->id}", [])->assertForbidden();
        $this->actingAs($staf)->get('/categories')->assertForbidden();
    }

    public function test_admin_can_manage_categories_and_cannot_delete_category_with_products(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/categories', ['nama_kategori' => 'Kosmetik'])->assertRedirect('/categories');
        $emptyCat = Category::query()->where('nama_kategori', 'Kosmetik')->firstOrFail();

        $this->actingAs($admin)->put("/categories/{$emptyCat->id}", ['nama_kategori' => 'Perawatan'])->assertRedirect('/categories');
        $this->assertDatabaseHas('categories', ['id' => $emptyCat->id, 'nama_kategori' => 'Perawatan']);

        $this->actingAs($admin)->delete("/categories/{$emptyCat->id}")->assertRedirect('/categories');
        $this->assertDatabaseMissing('categories', ['id' => $emptyCat->id]);

        $usedCat = Category::query()->create(['nama_kategori' => 'Makanan']);
        Product::query()->create([
            'kode_sku' => 'FM-504',
            'nama' => 'Roti',
            'category_id' => $usedCat->id,
            'harga' => 10000,
            'satuan' => 'bungkus',
            'stok' => 5,
            'stok_minimum' => 2,
        ]);

        $this->actingAs($admin)->delete("/categories/{$usedCat->id}")->assertSessionHasErrors('category');
        $this->assertDatabaseHas('categories', ['id' => $usedCat->id]);
    }
}
