<?php

namespace App\Jobs;

use App\Mail\UploadSummaryMail;
use App\Models\CsvUpload;
use App\Models\Disease;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class ProcessDiseaseCSV implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 300;

    public function __construct(
        private CsvUpload $csvUpload,
        private string    $notifyEmail
    ) {}

    public function handle(): void
    {
        $this->csvUpload->update(['status' => 'processing']);

        $filePath = Storage::disk('local')->path($this->csvUpload->file_path);

        if (! file_exists($filePath)) {
            $this->csvUpload->update(['status' => 'failed']);
            Log::error("CSV file not found: {$filePath}");
            return;
        }

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            $this->csvUpload->update(['status' => 'failed']);
            return;
        }

        $headers = fgetcsv($handle);
        if ($headers === false) {
            fclose($handle);
            $this->csvUpload->update(['status' => 'failed']);
            return;
        }
        $headers = array_map(fn($h) => strtolower(trim($h)), $headers);

        $rowNumber    = 1;
        $insertedRows = 0;
        $failedRows   = 0;
        $failedItems  = [];

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;

            if (empty(array_filter($row))) continue;

            $data = array_combine($headers, array_pad($row, count($headers), null));

            try {
                $this->insertDisease($data, $rowNumber);
                $insertedRows++;
            } catch (\Throwable $e) {
                $failedRows++;
                $failedItems[] = [
                    'row'    => $rowNumber,
                    'data'   => $data,
                    'reason' => $e->getMessage(),
                ];
                Log::warning("CSV row {$rowNumber} failed: " . $e->getMessage(), ['data' => $data]);
            }
        }

        fclose($handle);

        $totalRows = $rowNumber - 1;

        $this->csvUpload->update([
            'status'        => 'completed',
            'total_rows'    => $totalRows,
            'inserted_rows' => $insertedRows,
            'failed_rows'   => $failedRows,
            'failed_items'  => $failedItems,
        ]);

        $summary = $this->buildSummary($totalRows, $insertedRows, $failedRows, $failedItems);

        Mail::to($this->notifyEmail)
            ->cc('mhndev007@gmail.com')
            ->send(new UploadSummaryMail($this->csvUpload, $summary));

        Log::info("CSV processing complete. Inserted: {$insertedRows}, Failed: {$failedRows}");
    }

    private function insertDisease(array $data, int $rowNumber): void
    {
        $diseaseCode = trim($data['diseasecode'] ?? '');
        $name        = trim($data['name']        ?? '');

        if (empty($diseaseCode)) {
            throw new \InvalidArgumentException("'diseaseCode' is required and cannot be empty.");
        }
        if (empty($name)) {
            throw new \InvalidArgumentException("'name' is required and cannot be empty.");
        }

        if (Disease::where('disease_code', $diseaseCode)->exists()) {
            throw new \InvalidArgumentException("Duplicate diseaseCode '{$diseaseCode}' already exists.");
        }

        Disease::create([
            'cat_id'       => trim($data['catid']       ?? ''),
            'grade_code'   => trim($data['gradecode']   ?? ''),
            'disease_code' => $diseaseCode,
            'name'         => $name,
            'category'     => trim($data['category']    ?? '') ?: null,
            'description'  => trim($data['description'] ?? '') ?: null,
        ]);
    }

    private function buildSummary(int $total, int $inserted, int $failed, array $failedItems): array
    {
        return [
            'file_name'    => $this->csvUpload->file_name,
            'upload_id'    => $this->csvUpload->id,
            'total_rows'   => $total,
            'inserted'     => $inserted,
            'failed'       => $failed,
            'success_rate' => $total > 0 ? round(($inserted / $total) * 100, 2) . '%' : '0%',
            'failed_items' => $failedItems,
            'processed_at' => now()->toDateTimeString(),
        ];
    }

    public function failed(\Throwable $exception): void
    {
        $this->csvUpload->update(['status' => 'failed']);
        Log::error("ProcessDiseaseCSV job failed: " . $exception->getMessage());
    }
}
