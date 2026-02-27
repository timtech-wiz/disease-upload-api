<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessDiseaseCSV;
use App\Models\CsvUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UploadController extends Controller
{
    /**
     * Upload a CSV file and dispatch the processing job.
     */
    public function upload(Request $request): JsonResponse
    {
        // Validate the uploaded file
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:10240', // max 10MB
        ]);

        $uploadedFile = $request->file('file');
        $originalName = $uploadedFile->getClientOriginalName();

        $path = $uploadedFile->store('csv-uploads', 'local');

        $csvUpload = CsvUpload::create([
            'user_id'   => $request->user()->id,
            'file_name' => $originalName,
            'file_path' => $path,
            'status'    => 'pending',
        ]);

        ProcessDiseaseCSV::dispatch($csvUpload, $request->user()->email);

        return response()->json([
            'message'   => 'File uploaded successfully. Processing has been queued.',
            'upload_id' => $csvUpload->id,
            'file_name' => $originalName,
            'status'    => 'pending',
        ], 202);
    }

    /**
     * Get the status/result of a specific upload.
     */
    public function status(Request $request, int $id): JsonResponse
    {
        $csvUpload = CsvUpload::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $response = [
            'upload_id'     => $csvUpload->id,
            'file_name'     => $csvUpload->file_name,
            'status'        => $csvUpload->status,
            'total_rows'    => $csvUpload->total_rows,
            'inserted'      => $csvUpload->inserted_rows,
            'failed'        => $csvUpload->failed_rows,
            'uploaded_at'   => $csvUpload->created_at->toDateTimeString(),
        ];

        if ($csvUpload->status === 'completed' || $csvUpload->status === 'failed') {
            $response['failed_items'] = $csvUpload->failed_items ?? [];
            $response['summary'] = sprintf(
                '%d of %d rows inserted successfully. %d failed.',
                $csvUpload->inserted_rows,
                $csvUpload->total_rows,
                $csvUpload->failed_rows
            );
        }

        return response()->json($response);
    }

    /**
     * List all uploads by the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $uploads = CsvUpload::where('user_id', $request->user()->id)
            ->latest()
            ->get(['id', 'file_name', 'status', 'total_rows', 'inserted_rows', 'failed_rows', 'created_at']);

        return response()->json([
            'uploads' => $uploads,
            'total'   => $uploads->count(),
        ]);
    }
}
