<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArindoPostalCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_external_image_url_is_hidden_for_arindo_properties_but_available_for_products(): void
    {
        $seller = User::create([
            'name' => 'Arindo Seller',
            'email' => 'arindo-form-seller@example.com',
            'password' => bcrypt('password123'),
            'role' => 'seller',
            'seller_status' => 'approved',
        ]);

        $this->actingAs($seller)
            ->get(route('seller.arindo.properties.create'))
            ->assertOk()
            ->assertDontSee('Or use an external image URL')
            ->assertDontSee('name="image_url"', false)
            ->assertDontSee('Unit *')
            ->assertDontSee('Stock *')
            ->assertSee('type="hidden" name="unit" value="property"', false)
            ->assertSee('type="hidden" name="stock" value="0"', false)
            ->assertSee('Arindo Property Image')
            ->assertSee('name="image"', false);

        $this->actingAs($seller)
            ->get(route('seller.products.add'))
            ->assertOk()
            ->assertSee('Or use an external image URL')
            ->assertSee('Unit *')
            ->assertSee('Stock *')
            ->assertSee('Product Image')
            ->assertSee('name="image_url"', false);
    }

    public function test_seller_can_save_and_quickly_view_an_arindo_property_postal_code(): void
    {
        $seller = User::create([
            'name' => 'Arindo Seller',
            'email' => 'arindo-seller@example.com',
            'password' => bcrypt('password123'),
            'role' => 'seller',
            'seller_status' => 'approved',
        ]);
        $category = Category::create([
            'name' => 'Property '.uniqid(),
            'slug' => 'property-'.uniqid(),
        ]);

        $this->actingAs($seller)
            ->get(route('seller.arindo.properties.create'))
            ->assertOk()
            ->assertSee('Postal Code')
            ->assertSee('name="postal_code"', false);

        $this->actingAs($seller)
            ->post(route('seller.products.store'), [
                'name' => 'Mango Farm',
                'price' => 100,
                'stock' => 1,
                'description' => 'Arindo property',
                'category_id' => $category->id,
                'unit' => 'property',
                'is_arindo' => '1',
                'location' => 'Victoria, Oriental Mindoro',
                'postal_code' => '5205',
            ])
            ->assertRedirect(route('seller.products'));

        $property = Product::where('seller_id', $seller->id)->firstOrFail();
        $this->assertSame('5205', $property->postal_code);

        $this->actingAs($seller)
            ->get(route('seller.arindo.properties'))
            ->assertOk()
            ->assertSee('Postal code: 5205');

        $this->actingAs($seller)
            ->get(route('seller.products.edit', $property->id))
            ->assertOk()
            ->assertSee('flex w-full flex-col gap-3 p-3 sm:gap-4 sm:p-4 md:flex-row md:gap-6 md:p-6', false)
            ->assertSee('rounded bg-white p-3 shadow sm:p-4 md:p-6', false)
            ->assertDontSee('name="stock"', false)
            ->assertSee('value="5205"', false);

        $this->actingAs($seller)
            ->patch(route('seller.products.update', $property->id), [
                'name' => $property->name,
                'price' => $property->price,
                'description' => $property->description,
                'category_id' => $property->category_id,
                'unit' => $property->unit,
                'is_arindo' => '1',
                'location' => $property->location,
                'postal_code' => '5206',
            ])
            ->assertRedirect(route('seller.products'));

        $this->assertSame('5206', $property->fresh()->postal_code);
        $this->assertSame(1, $property->fresh()->stock);
    }

    public function test_postal_code_cannot_exceed_twenty_characters(): void
    {
        $seller = User::create([
            'name' => 'Arindo Seller',
            'email' => 'arindo-seller-'.uniqid().'@example.com',
            'password' => bcrypt('password123'),
            'role' => 'seller',
            'seller_status' => 'approved',
        ]);
        $category = Category::create([
            'name' => 'Property '.uniqid(),
            'slug' => 'property-'.uniqid(),
        ]);

        $this->actingAs($seller)
            ->post(route('seller.products.store'), [
                'name' => 'Mango Farm',
                'price' => 100,
                'stock' => 1,
                'category_id' => $category->id,
                'unit' => 'property',
                'is_arindo' => '1',
                'postal_code' => str_repeat('1', 21),
            ])
            ->assertSessionHasErrors('postal_code');
    }

    public function test_arindo_listings_are_inquiry_only_and_open_the_seller_message_thread(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $seller = User::factory()->create(['role' => 'seller']);
        $category = Category::create([
            'name' => 'Arindo Properties',
            'slug' => 'arindo-properties',
        ]);
        $property = Product::create([
            'name' => 'Victoria Mango Farm',
            'price' => 250000,
            'stock' => 1,
            'category_id' => $category->id,
            'seller_id' => $seller->id,
            'is_arindo' => true,
            'arindo_status' => 'available_for_arindo',
            'location' => 'Victoria, Oriental Mindoro',
            'postal_code' => '5205',
            'loan_amount' => 100000,
            'term_years' => 5,
        ]);

        $this->actingAs($customer)
            ->get('/dashboard?category=arindo')
            ->assertOk()
            ->assertSee('Victoria Mango Farm')
            ->assertSee('Message seller')
            ->assertSee(route('profile.notifications', ['recipient_id' => $seller->id, 'product_id' => $property->id]), false)
            ->assertSee('col-span-full flex min-h-52', false)
            ->assertDontSee('Add to Cart')
            ->assertDontSee('Buy Now');

        $this->get(route('products.show', $property))
            ->assertOk()
            ->assertSee('Message seller')
            ->assertSee('tel:+939569985725', false)
            ->assertSee('+939569985725')
            ->assertDontSee('Add to Cart')
            ->assertDontSee('Login to Add');

        $this->get(route('profile.notifications', ['recipient_id' => $seller->id]))
            ->assertOk()
            ->assertSee('data-chat-form', false)
            ->assertSee('data-recipient-id="'.$seller->id.'"', false)
            ->assertSee($seller->name);

        $this->post(route('inquiries.store'), [
            'message' => 'I would like to know more about this property.',
            'recipient_id' => $seller->id,
            'recipient_name' => $seller->name,
            'recipient_role' => 'seller',
        ])->assertRedirect();

        $this->assertDatabaseHas('inquiries', [
            'user_id' => $customer->id,
            'recipient_id' => $seller->id,
            'message' => 'I would like to know more about this property.',
        ]);

        $this->get(route('profile.notifications', ['recipient_id' => $seller->id]))
            ->assertOk()
            ->assertSee($seller->name)
            ->assertSee('I would like to know more about this property.');
    }

    public function test_regular_dashboard_products_keep_purchase_actions(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create([
            'name' => 'Produce',
            'slug' => 'produce',
        ]);
        Product::create([
            'name' => 'Fresh Mango',
            'price' => 100,
            'stock' => 5,
            'category_id' => $category->id,
        ]);

        $this->actingAs($customer)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Add to Cart')
            ->assertSee('Buy Now');
    }

    public function test_seller_can_upload_land_photos_and_a_soil_report(): void
    {
        Storage::fake('public');

        $seller = User::create([
            'name' => 'Arindo Seller',
            'email' => 'arindo-files-'.uniqid().'@example.com',
            'password' => bcrypt('password123'),
            'role' => 'seller',
            'seller_status' => 'approved',
        ]);
        $category = Category::create([
            'name' => 'Property '.uniqid(),
            'slug' => 'property-'.uniqid(),
        ]);

        $this->actingAs($seller)
            ->post(route('seller.products.store'), [
                'name' => 'Farm with documents',
                'price' => 100,
                'stock' => 1,
                'category_id' => $category->id,
                'unit' => 'property',
                'is_arindo' => '1',
                'location' => 'Victoria, Oriental Mindoro',
                'land_photo_uploads' => [
                    $this->fakePng('farm-one.png'),
                    $this->fakePng('farm-two.png'),
                ],
                'soil_report_file' => UploadedFile::fake()->create('soil-report.pdf', 100, 'application/pdf'),
                'legal_document_file' => $this->fakePng('land-title.png'),
            ])
            ->assertRedirect(route('seller.products'));

        $property = Product::where('seller_id', $seller->id)->firstOrFail();
        $this->assertCount(2, $property->land_photo_urls);
        $this->assertStringContainsString('/storage/arindo/land-photos/', $property->land_photo_urls[0]);
        $this->assertStringContainsString('/storage/arindo/land-photos/', $property->land_photo_urls[1]);
        $this->assertStringContainsString('/storage/arindo/soil-reports/', $property->soil_report_url);
        $this->assertStringContainsString('/storage/arindo/legal-documents/', $property->legal_document_url);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', parse_url($property->land_photo_urls[0], PHP_URL_PATH)));
        Storage::disk('public')->assertExists(str_replace('/storage/', '', parse_url($property->soil_report_url, PHP_URL_PATH)));
        Storage::disk('public')->assertExists(str_replace('/storage/', '', parse_url($property->legal_document_url, PHP_URL_PATH)));

        $this->actingAs($seller)
            ->get(route('seller.products.edit', $property->id))
            ->assertOk()
            ->assertSee('Add land photos')
            ->assertSee('Replace with uploaded soil report')
            ->assertSee('Or upload a replacement photo or PDF');

        $previousPhotos = $property->land_photo_urls;
        $previousLegalDocument = $property->legal_document_url;
        $this->actingAs($seller)
            ->patch(route('seller.products.update', $property->id), [
                'name' => $property->name,
                'price' => $property->price,
                'stock' => $property->stock,
                'category_id' => $property->category_id,
                'unit' => $property->unit,
                'is_arindo' => '1',
                'location' => $property->location,
                'postal_code' => $property->postal_code,
                'land_photo_urls' => implode("\n", $previousPhotos),
                'land_photo_uploads' => [$this->fakePng('farm-three.png')],
                'soil_report_file' => UploadedFile::fake()->create('updated-soil-report.pdf', 100, 'application/pdf'),
                'legal_document_file' => $this->fakePng('updated-land-title.png'),
            ])
            ->assertRedirect(route('seller.products'));

        $this->assertCount(3, $property->fresh()->land_photo_urls);
        $this->assertNotSame($property->soil_report_url, $property->fresh()->soil_report_url);
        $this->assertNotSame($previousLegalDocument, $property->fresh()->legal_document_url);
        Storage::disk('public')->assertMissing(str_replace('/storage/', '', parse_url($previousLegalDocument, PHP_URL_PATH)));
        Storage::disk('public')->assertExists(str_replace('/storage/', '', parse_url($property->fresh()->legal_document_url, PHP_URL_PATH)));
    }

    public function test_invalid_arindo_document_uploads_are_rejected(): void
    {
        Storage::fake('public');

        $seller = User::create([
            'name' => 'Arindo Seller',
            'email' => 'arindo-invalid-files-'.uniqid().'@example.com',
            'password' => bcrypt('password123'),
            'role' => 'seller',
            'seller_status' => 'approved',
        ]);
        $category = Category::create([
            'name' => 'Property '.uniqid(),
            'slug' => 'property-'.uniqid(),
        ]);

        $this->actingAs($seller)
            ->post(route('seller.products.store'), [
                'name' => 'Farm with invalid documents',
                'price' => 100,
                'stock' => 1,
                'category_id' => $category->id,
                'unit' => 'property',
                'is_arindo' => '1',
                'land_photo_uploads' => [UploadedFile::fake()->create('notes.txt', 10, 'text/plain')],
                'soil_report_file' => UploadedFile::fake()->create('report.exe', 10, 'application/octet-stream'),
                'legal_document_file' => UploadedFile::fake()->create('title.exe', 10, 'application/octet-stream'),
            ])
            ->assertSessionHasErrors(['land_photo_uploads.0', 'soil_report_file', 'legal_document_file']);
    }

    private function fakePng(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
        );
    }
}
