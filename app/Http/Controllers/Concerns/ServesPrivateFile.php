<?php
namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

trait ServesPrivateFile
{
    protected function servePrivateFile(string $storagePath, string $fileName): Response
    {
        $path = str_replace('/', DIRECTORY_SEPARATOR,
                    Storage::disk('private')->path($storagePath));

        abort_if(!file_exists($path), 404);

        $ext  = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $mime = match($ext) {
            'pdf'        => 'application/pdf',
            'jpg','jpeg' => 'image/jpeg',
            'png'        => 'image/png',
            'doc'        => 'application/msword',
            'docx'       => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'ppt'        => 'application/vnd.ms-powerpoint',
            'pptx'       => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            default      => 'application/octet-stream',
        };

        return response()->make(
            file_get_contents($path),
            200,
            [
                'Content-Type'        => $mime,
                'Content-Disposition' => 'inline; filename="'.addslashes($fileName).'"',
            ]
        );
    }
}
