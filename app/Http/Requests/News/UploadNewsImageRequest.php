<?php

namespace App\Http\Requests\News;

use Illuminate\Foundation\Http\FormRequest;

/**
 * An image inserted into the article body from the editor toolbar. Uploaded
 * on its own, before the article is saved, so either writing permission is
 * enough: a new article needs create, an existing one update.
 */
class UploadNewsImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->canAny(['news.create', 'news.update']);
    }

    public function rules(): array
    {
        return [
            'image' => ['required', 'image', 'mimes:'.implode(',', config('cms.media.image.mimes')), 'max:'.config('cms.media.image.max_kb')],
        ];
    }

    public function attributes(): array
    {
        return ['image' => 'gambar'];
    }
}
