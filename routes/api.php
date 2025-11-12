<?php

use App\Http\Controllers\FileUploadController;
use Illuminate\Support\Facades\Route;

Route::prefix('file-uploads')->group(function () {
    Route::post('/', [FileUploadController::class, 'store']);
    Route::get('/', [FileUploadController::class, 'list']);
    Route::get('/{fileUpload}', [FileUploadController::class, 'show']);
});