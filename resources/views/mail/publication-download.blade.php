<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Tautan unduhan publikasi</title>
</head>
<body style="margin:0;padding:24px;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#111827;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:6px;">
        <tr>
            <td style="padding:20px 24px;border-bottom:1px solid #e5e7eb;">
                <p style="margin:0;font-size:12px;color:#6b7280;">{{ $tenant->name }}</p>
                <h1 style="margin:4px 0 0;font-size:18px;">Tautan unduhan publikasi</h1>
            </td>
        </tr>
        <tr>
            <td style="padding:20px 24px;font-size:14px;line-height:1.6;">
                <p style="margin:0 0 12px;">Halo {{ $download->name }},</p>
                <p style="margin:0 0 16px;">Terima kasih atas minat Anda. Publikasi yang Anda minta dapat diunduh melalui tautan berikut:</p>

                <p style="margin:0 0 4px;font-weight:bold;">{{ $title }}</p>
                <p style="margin:0 0 20px;">
                    <a href="{{ $fileUrl }}"
                       style="display:inline-block;padding:10px 18px;background:#111827;color:#ffffff;text-decoration:none;border-radius:4px;">Unduh publikasi</a>
                </p>

                <p style="margin:0;font-size:12px;color:#6b7280;word-break:break-all;">
                    Jika tombol tidak berfungsi, salin alamat ini ke peramban Anda:<br>{{ $fileUrl }}
                </p>
            </td>
        </tr>
        <tr>
            <td style="padding:12px 24px;border-top:1px solid #e5e7eb;font-size:12px;color:#6b7280;">
                Anda menerima email ini karena alamat Anda dimasukkan pada formulir unduhan publikasi {{ $tenant->name }}. Abaikan email ini jika Anda tidak memintanya.
            </td>
        </tr>
    </table>
</body>
</html>
