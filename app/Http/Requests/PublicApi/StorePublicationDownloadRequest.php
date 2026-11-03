<?php

namespace App\Http\Requests\PublicApi;

use App\Models\Publication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A visitor asking for a publication's file. The link itself is never taken
 * from the caller — only `publication_id`, resolved against this tenant's own
 * table — so the email can only ever carry a file the CMS published. The
 * free-text fields still land in an email, so they reject links and markup.
 */
class StorePublicationDownloadRequest extends FormRequest
{
    private ?Publication $publication = null;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $email = config('cms.public_api.contact.email_dns_check') ? 'email:rfc,strict,dns' : 'email:rfc,strict';

        return [
            // "tenant." matters: an exists rule defaults to the central
            // connection, where this table does not exist (context.md §5.1).
            'publication_id' => ['required', 'integer', Rule::exists('tenant.publications', 'id')],
            'email' => ['required', 'string', $email, 'max:255'],
            'name' => ['required', 'string', 'min:2', 'max:100', 'not_regex:~https?://|www\.|[<>\r\n]~i'],
            'description' => ['nullable', 'string', 'max:2000', 'not_regex:~https?://|www\.|<\s*/?\s*[a-z!][^>]*>~i'],
            // Honeypot, same contract as POST contact.
            'website' => ['nullable', 'string'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->has('publication_id')) {
                return;
            }

            if (! $this->publication()?->file_path) {
                $validator->errors()->add('publication_id', 'Publikasi ini belum memiliki file untuk diunduh.');
            }
        });
    }

    /** Looked up once and shared by the validator and the controller. */
    public function publication(): ?Publication
    {
        return $this->publication ??= Publication::find($this->input('publication_id'));
    }

    public function messages(): array
    {
        return [
            'name.not_regex' => 'Nama tidak boleh berisi tautan atau tanda < >.',
            'description.not_regex' => 'Keterangan tidak boleh berisi tautan atau kode HTML.',
        ];
    }

    public function attributes(): array
    {
        return [
            'publication_id' => 'publikasi',
            'email' => 'email',
            'name' => 'nama',
            'description' => 'keterangan',
        ];
    }

    public function isHoneypotTripped(): bool
    {
        return filled($this->input('website'));
    }
}
