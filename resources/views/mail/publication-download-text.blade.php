{{-- Plain-text part: raw output is correct here, nothing renders it as HTML. --}}
Tautan unduhan publikasi — {!! $tenant->name !!}

Halo {!! $download->name !!},

Terima kasih atas minat Anda. Publikasi yang Anda minta dapat diunduh melalui tautan berikut:

{!! $title !!}
{!! $fileUrl !!}

--
Anda menerima email ini karena alamat Anda dimasukkan pada formulir unduhan publikasi {!! $tenant->name !!}. Abaikan email ini jika Anda tidak memintanya.
