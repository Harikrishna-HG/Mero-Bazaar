<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Services\ImageUploader;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

trait StoresImages
{
    /**
     * Store an optional upload and return the path to save. Without an upload the current path is kept.
     */
    private function storeImage(Request $request, string $field, string $directory, ?string $current = null): ?string
    {
        $file = $request->file($field);

        return $file instanceof UploadedFile ? $this->storeFile($file, $directory, $field) : $current;
    }

    private function storeFile(UploadedFile $file, string $directory, string $field): string
    {
        try {
            return app(ImageUploader::class)->store($file, $directory);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([$field => $e->getMessage()]);
        }
    }
}
