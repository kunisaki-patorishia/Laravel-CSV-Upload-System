<?php

namespace Tests\Feature;

use App\Models\FileUpload;
use App\Models\Product;
use App\Jobs\ProcessCsvUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProcessCsvUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    /** @test */
    public function it_processes_csv_and_creates_products()
    {
        $csvContent = "UNIQUE_KEY,PRODUCT_TITLE,PRODUCT_DESCRIPTION,STYLE#,SANMAR_MAINFRAME_COLOR,SIZE,COLOR_NAME,PIECE_PRICE\n";
        $csvContent .= "ABC123,Test Product,Description here,STYLE1,Blue,M,Navy Blue,29.99\n";
        $csvContent .= "DEF456,Another Product,Another desc,STYLE2,Red,L,Crimson,39.99\n";

        $filename = 'uploads/test.csv';
        Storage::put($filename, $csvContent);

        $fileUpload = FileUpload::create([
            'original_filename' => 'test.csv',
            'stored_filename' => $filename,
            'file_hash' => hash('sha256', $csvContent),
            'status' => 'pending',
        ]);

        $job = new ProcessCsvUpload($fileUpload->id);
        $job->handle();

        $this->assertEquals(2, Product::count());
        $this->assertDatabaseHas('products', [
            'unique_key' => 'ABC123',
            'product_title' => 'Test Product',
        ]);

        $fileUpload->refresh();
        $this->assertEquals('completed', $fileUpload->status);
        $this->assertEquals(2, $fileUpload->created_count);
        $this->assertEquals(0, $fileUpload->updated_count);
    }

    /** @test */
    public function it_updates_existing_products_on_duplicate_unique_key()
    {
        // Create existing product
        Product::create([
            'unique_key' => 'ABC123',
            'product_title' => 'Old Title',
            'piece_price' => 19.99,
        ]);

        $csvContent = "UNIQUE_KEY,PRODUCT_TITLE,PRODUCT_DESCRIPTION,STYLE#,SANMAR_MAINFRAME_COLOR,SIZE,COLOR_NAME,PIECE_PRICE\n";
        $csvContent .= "ABC123,Updated Title,New description,STYLE1,Blue,M,Navy Blue,29.99\n";

        $filename = 'uploads/test.csv';
        Storage::put($filename, $csvContent);

        $fileUpload = FileUpload::create([
            'original_filename' => 'test.csv',
            'stored_filename' => $filename,
            'file_hash' => hash('sha256', $csvContent),
            'status' => 'pending',
        ]);

        $job = new ProcessCsvUpload($fileUpload->id);
        $job->handle();

        $this->assertEquals(1, Product::count());
        
        $product = Product::where('unique_key', 'ABC123')->first();
        $this->assertEquals('Updated Title', $product->product_title);
        $this->assertEquals(29.99, $product->piece_price);

        $fileUpload->refresh();
        $this->assertEquals(0, $fileUpload->created_count);
        $this->assertEquals(1, $fileUpload->updated_count);
    }

    /** @test */
    public function it_cleans_non_utf8_characters()
    {
        $csvContent = "UNIQUE_KEY,PRODUCT_TITLE,PRODUCT_DESCRIPTION,STYLE#,SANMAR_MAINFRAME_COLOR,SIZE,COLOR_NAME,PIECE_PRICE\n";
        $csvContent .= "ABC123,Test\xA0Product,Description,STYLE1,Blue,M,Navy,29.99\n";

        $filename = 'uploads/test.csv';
        Storage::put($filename, $csvContent);

        $fileUpload = FileUpload::create([
            'original_filename' => 'test.csv',
            'stored_filename' => $filename,
            'file_hash' => hash('sha256', $csvContent),
            'status' => 'pending',
        ]);

        $job = new ProcessCsvUpload($fileUpload->id);
        $job->handle();

        $product = Product::first();
        $this->assertNotEmpty($product->product_title);
        $this->assertStringNotContainsString("\xA0", $product->product_title);
    }
}