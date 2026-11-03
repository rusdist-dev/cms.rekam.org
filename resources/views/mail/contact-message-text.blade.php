{{-- Plain-text part: raw output is correct here, nothing renders it as HTML. --}}
Pesan kontak baru — {!! $tenant->name !!}

Nama    : {!! $contact->name !!}
Email   : {!! $contact->email !!}
@if (filled($contact->phone))
Telepon : {!! $contact->phone !!}
@endif
@if (filled($contact->subject))
Subjek  : {!! $contact->subject !!}
@endif
@if (filled($contact->address))
Alamat  : {!! $contact->address !!}
@endif
Privat  : {!! $contact->is_private ? 'Ya' : 'Tidak' !!}
IP      : {!! $contact->ip !!}

{!! $contact->message !!}

--
Balas email ini untuk menjawab langsung ke pengirim. Pesan juga tersimpan di menu Kontak CMS.
