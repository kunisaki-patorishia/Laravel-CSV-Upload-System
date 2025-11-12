<?php

namespace App\Jobs;

use App\Models\FileUpload;
use App\Models\Product;
use App\Events\FileUploadStatusChanged;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use League\Csv\Reader;

class ProcessCsvUpload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 600;
    public $tries = 3;

    protected $fileUploadId;

    public function __construct(int $fileUploadId)
    {
        $this->fileUploadId = $fileUploadId;
    }

    public function handle(): void
    {
        $fileUpload = FileUpload::findOrFail($this->fileUploadId);

        try {
            $fileUpload->update([
                'status' => 'processing',
                'started_at' => now(),
            ]);
            
            broadcast(new FileUploadStatusChanged($fileUpload))->toOthers();

            $filePath = storage_path('app/' . $fileUpload->stored_filename);
            
            if (!file_exists($filePath)) {
                throw new \Exception('File not found');
            }

            // Read and parse CSV
            $csv = Reader::createFromPath($filePath, 'r');
            $csv->setHeaderOffset(0);
            
            $records = iterator_to_array($csv->getRecords());
            $totalRows = count($records);
            
            $fileUpload->update(['total_rows' => $totalRows]);
            
            $createdCount = 0;
            $updatedCount = 0;
            $processedRows = 0;

            // Process in chunks for better performance
            $chunks = array_chunk($records, 500);
            
            foreach ($chunks as $chunk) {
                DB::transaction(function () use ($chunk, &$createdCount, &$updatedCount, &$processedRows, $fileUpload) {
                    foreach ($chunk as $row) {
                        $cleanedRow = $this->cleanRow($row);
                        
                        // Check if record exists - UPSERT logic
                        $existing = Product::where('unique_key', $cleanedRow['unique_key'])->first();
                        
                        if ($existing) {
                            // Update existing record
                            $existing->update($cleanedRow);
                            $updatedCount++;
                        } else {
                            // Create new record
                            Product::create($cleanedRow);
                            $createdCount++;
                        }
                        
                        $processedRows++;
                    }
                    
                    // Update progress
                    $fileUpload->update([
                        'processed_rows' => $processedRows,
                        'created_count' => $createdCount,
                        'updated_count' => $updatedCount,
                    ]);
                    
                    broadcast(new FileUploadStatusChanged($fileUpload->fresh()))->toOthers();
                });
            }

            $fileUpload->update([
                'status' => 'completed',
                'completed_at' => now(),
                'processed_rows' => $processedRows,
                'created_count' => $createdCount,
                'updated_count' => $updatedCount,
            ]);
            
            broadcast(new FileUploadStatusChanged($fileUpload))->toOthers();

        } catch (\Exception $e) {
            $fileUpload->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);
            
            broadcast(new FileUploadStatusChanged($fileUpload))->toOthers();
            
            throw $e;
        }
    }

    protected function cleanRow(array $row): array
    {
        return [
            'unique_key' => $this->cleanUtf8($row['UNIQUE_KEY'] ?? ''),
            'product_title' => $this->cleanUtf8($row['PRODUCT_TITLE'] ?? ''),
            'product_description' => $this->cleanUtf8($row['PRODUCT_DESCRIPTION'] ?? ''),
            'style' => $this->cleanUtf8($row['STYLE#'] ?? ''),
            'sanmar_mainframe_color' => $this->cleanUtf8($row['SANMAR_MAINFRAME_COLOR'] ?? ''),
            'size' => $this->cleanUtf8($row['SIZE'] ?? ''),
            'color_name' => $this->cleanUtf8($row['COLOR_NAME'] ?? ''),
            'piece_price' => $this->cleanPrice($row['PIECE_PRICE'] ?? null),
        ];
    }

    protected function cleanUtf8(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        
        // Remove non-UTF-8 characters
        $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
        $value = preg_replace('/[^\x{0009}\x{000a}\x{000d}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $value);
        
        return trim($value);
    }

    protected function cleanPrice($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        
        // Remove currency symbols and clean
        $value = preg_replace('/[^0-9.]/', '', $value);
        
        return $value !== '' ? (float) $value : null;
    }

    public function failed(\Throwable $exception): void
    {
        $fileUpload = FileUpload::find($this->fileUploadId);
        
        if ($fileUpload) {
            $fileUpload->update([
                'status' => 'failed',
                'error_message' => $exception->getMessage(),
                'completed_at' => now(),
            ]);
            
            broadcast(new FileUploadStatusChanged($fileUpload))->toOthers();
        }
    }
}