<?php

namespace App\Http\Controllers;

use App\Models\FoundationSkDocument;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class FoundationSkDocumentDownloadController extends Controller
{
    public function __invoke(FoundationSkDocument $document)
    {
        Gate::authorize('view', $document);

        $path = trim((string) $document->file_path);
        abort_if($path === '', 404, 'File dokumen SK belum tersedia.');

        $disk = Storage::disk('documents');
        abort_unless($disk->exists($path), 404, 'File dokumen SK tidak ditemukan.');

        $filename = trim((string) $document->original_filename) ?: basename($path);

        return $disk->download($path, $filename, [
            'Content-Type' => $document->mime_type ?: 'application/pdf',
        ]);
    }
}
