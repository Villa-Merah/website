<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses LMS Villa Merah</title>
</head>
<body style="margin:0;padding:0;background:#0A1A4B;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#0A1A4B;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#1A2957;border:1px solid #2E3F72;border-radius:16px;">
                    <tr>
                        <td style="padding:32px 28px 8px;">
                            <span style="display:inline-block;background:#FCCB2A;color:#0A1A4B;font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;padding:6px 12px;border-radius:999px;">Akses LMS</span>
                            <h1 style="margin:20px 0 0;color:#F3F5FF;font-size:24px;line-height:1.3;">Selamat datang, {{ $pendaftaran->nama }}!</h1>
                            <p style="margin:12px 0 0;color:#C3CBE3;font-size:15px;line-height:1.6;">Kamu sudah terdaftar sebagai siswa Bimbel Gambar Villa Merah. Materi, video tutorial, dan tugas bisa kamu akses lewat LMS.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px 0;">
                            <div style="background:#0A1A4B;border:1px solid #2E3F72;border-radius:12px;padding:16px;color:#F3F5FF;font-size:15px;line-height:1.6;">{!! nl2br(e($pesan)) !!}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px 28px;">
                            <a href="{{ $urlLms }}" style="display:inline-block;background:#FCCB2A;color:#0A1A4B;font-size:16px;font-weight:bold;text-decoration:none;padding:14px 28px;border-radius:12px;">Masuk ke LMS</a>
                            <p style="margin:16px 0 0;color:#C3CBE3;font-size:13px;line-height:1.6;">Atau buka: <a href="{{ $urlLms }}" style="color:#FCCB2A;">{{ $urlLms }}</a></p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0 28px 28px;border-top:1px solid #2E3F72;">
                            <p style="margin:20px 0 0;color:#C3CBE3;font-size:13px;line-height:1.6;">Ada kendala masuk? Balas email ini atau hubungi admin cabang {{ $pendaftaran->namaCabang() }} lewat WhatsApp.</p>
                            <p style="margin:12px 0 0;color:#F3F5FF;font-size:13px;font-weight:bold;">Bimbel Gambar Villa Merah</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
