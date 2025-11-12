<?php

namespace App\Http\Controllers;

use App\Models\FileUpload;
use App\Jobs\ProcessCsvUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileUploadController extends Controller
{
    public function index()
    {
        return view('uploads.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        $file = $request->file('file');
        $originalName = $file->getClientOriginalName();
        
        // Calculate file hash for idempotency
        $fileHash = hash_file('sha256', $file->getRealPath());
        
        // Check if this exact file was already uploaded
        $existingUpload = FileUpload::where('file_hash', $fileHash)->first();
        
        if ($existingUpload) {
            return response()->json([
                'message' => 'This file has already been uploaded',
                'file_upload' => $existingUpload,
                'is_duplicate' => true,
            ]);
        }

        // Store file with unique name
        $storedName = 'uploads/' . Str::uuid() . '.csv';
        $file->storeAs('', $storedName);

        // Create file upload record
        $fileUpload = FileUpload::create([
            'original_filename' => $originalName,
            'stored_filename' => $storedName,
            'file_hash' => $fileHash,
            'status' => 'pending',
        ]);

        // Dispatch job to process the file
        ProcessCsvUpload::dispatch($fileUpload->id);

        return response()->json([
            'message' => 'File uploaded successfully and queued for processing',
            'file_upload' => $fileUpload,
            'is_duplicate' => false,
        ], 201);
    }

    public function list()
    {
        $uploads = FileUpload::orderBy('created_at', 'desc')
            ->take(50)
            ->get();

        return response()->json($uploads);
    }

    public function show(FileUpload $fileUpload)
    {
        return response()->json($fileUpload);
    }
}