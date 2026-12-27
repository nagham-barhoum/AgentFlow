<?php

namespace App\Http\Requests\Documents;

use Illuminate\Foundation\Http\FormRequest;

abstract class DocumentUploadRequest extends FormRequest
{
    public const MAX_FILE_KB = 10240;

    protected const PDF_RULES = ['bail', 'required', 'file', 'max:'.self::MAX_FILE_KB, 'extensions:pdf', 'mimetypes:application/pdf'];
}
