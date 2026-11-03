<?php

namespace App\Http\Requests\PublicApi;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The only public write in the whole system (plan.md Fase 6), so this is
 * deliberately narrow: no `status`/`ip` field accepted from the caller — the
 * controller forces those server-side, matching ContactMessage's fillable
 * and migration default exactly.
 *
 * Every accepted message is also emailed to the developers, so the rules lean
 * strict: fields that have no business carrying links or markup reject them,
 * and anything that would end up in a mail header rejects line breaks.
 */
class StorePublicContactRequest extends FormRequest
{
    /** Matches anything that looks like a link, with or without a scheme. */
    private const LINK_PATTERN = '~(?:https?://|www\.)\S+~i';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $email = config('cms.public_api.contact.email_dns_check') ? 'email:rfc,strict,dns' : 'email:rfc,strict';

        return [
            'name' => ['required', 'string', 'min:2', 'max:100', 'not_regex:~https?://|www\.|[<>\r\n]~i'],
            'email' => ['required', 'string', $email, 'max:255'],
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+()\-.\s]{6,32}$/'],
            'subject' => ['nullable', 'string', 'max:150', 'not_regex:~https?://|[<>\r\n]~i'],
            'message' => ['required', 'string', 'min:10', 'max:5000', 'not_regex:~<\s*/?\s*[a-z!][^>]*>~i'],
            'address' => ['nullable', 'string', 'max:500', 'not_regex:~https?://|[<>]~i'],
            'is_private' => ['nullable', 'boolean'],
            // Honeypot: hidden via CSS on the real form, so a genuine visitor
            // never fills it — any value here means a bot did.
            'website' => ['nullable', 'string'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $max = config('cms.public_api.contact.max_links');
            $links = preg_match_all(self::LINK_PATTERN, (string) $this->input('message'));

            if ($links > $max) {
                $validator->errors()->add('message', "Pesan tidak boleh berisi lebih dari {$max} tautan.");
            }
        });
    }

    public function messages(): array
    {
        return [
            'name.not_regex' => 'Nama tidak boleh berisi tautan atau tanda < >.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, dan + ( ) - .',
            'subject.not_regex' => 'Subjek tidak boleh berisi tautan, tanda < >, atau baris baru.',
            'message.not_regex' => 'Pesan tidak boleh berisi kode HTML.',
            'address.not_regex' => 'Alamat tidak boleh berisi tautan atau tanda < >.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'email' => 'email',
            'phone' => 'telepon',
            'subject' => 'subjek',
            'message' => 'pesan',
            'address' => 'alamat',
        ];
    }

    public function isHoneypotTripped(): bool
    {
        return filled($this->input('website'));
    }
}
