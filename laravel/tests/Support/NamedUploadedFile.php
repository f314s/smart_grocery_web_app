<?php

namespace Tests\Support;

use Illuminate\Http\UploadedFile;

/**
 * Workaround for Livewire's Testable->upload() which reads
 * `$file->name` directly (not getClientOriginalName()). In a normal
 * request flow that property is set on the in-memory upload wrapper
 * built from JS metadata; in tests we wrap a plain UploadedFile.
 */
class NamedUploadedFile extends UploadedFile
{
    public function __construct(string $path, string $clientOriginalName, string $clientMimeType = null, int $error = null, bool $test = true)
    {
        parent::__construct($path, $clientOriginalName, $clientMimeType, $error, $test);
    }

    public function __get($name)
    {
        if ($name === 'name') {
            return $this->getClientOriginalName();
        }

        return null;
    }
}