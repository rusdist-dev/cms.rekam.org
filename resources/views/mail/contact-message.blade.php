<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Pesan kontak baru</title>
</head>
<body style="margin:0;padding:24px;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#111827;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:6px;">
        <tr>
            <td style="padding:20px 24px;border-bottom:1px solid #e5e7eb;">
                <p style="margin:0;font-size:12px;color:#6b7280;">{{ $tenant->name }}</p>
                <h1 style="margin:4px 0 0;font-size:18px;">Pesan kontak baru</h1>
            </td>
        </tr>
        <tr>
            <td style="padding:20px 24px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;">
                    @foreach ([
                        'Nama' => $contact->name,
                        'Email' => $contact->email,
                        'Telepon' => $contact->phone,
                        'Subjek' => $contact->subject,
                        'Alamat' => $contact->address,
                        'Privat' => $contact->is_private ? 'Ya' : 'Tidak',
                        'IP' => $contact->ip,
                        'Waktu' => $contact->created_at?->timezone(config('app.timezone'))->format('d M Y H:i'),
                    ] as $label => $value)
                        @if (filled($value))
                            <tr>
                                <td style="padding:4px 12px 4px 0;width:90px;color:#6b7280;vertical-align:top;">{{ $label }}</td>
                                <td style="padding:4px 0;vertical-align:top;">{{ $value }}</td>
                            </tr>
                        @endif
                    @endforeach
                </table>

                <div style="margin-top:16px;padding:12px 16px;background:#f9fafb;border-left:3px solid #9ca3af;font-size:14px;line-height:1.6;">
                    {!! nl2br(e($contact->message)) !!}
                </div>
            </td>
        </tr>
        <tr>
            <td style="padding:12px 24px;border-top:1px solid #e5e7eb;font-size:12px;color:#6b7280;">
                Balas email ini untuk menjawab langsung ke pengirim. Pesan juga tersimpan di menu Kontak CMS.
            </td>
        </tr>
    </table>
</body>
</html>
