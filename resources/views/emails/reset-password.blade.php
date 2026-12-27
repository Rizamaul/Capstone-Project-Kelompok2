<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Kata Sandi - ASSISTIN</title>
</head>
<body style="margin:0;padding:0;background-color:#F8F9FE;font-family:Poppins,Arial,sans-serif;color:#0F172A;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;background-color:#F8F9FE;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background-color:#FFFFFF;border:1px solid #DCE0E8;border-radius:16px;overflow:hidden;">
                    <tr>
                        <td style="padding:24px 32px;background-color:#155DFC;color:#FFFFFF;">
                            <div style="font-size:20px;font-weight:800;letter-spacing:-0.02em;">
                                ASSIST<span style="color:#FBBF24;">IN</span>
                            </div>
                            <div style="margin-top:4px;font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:rgba(255,255,255,0.88);">
                                PORTAL ASISTEN PRAKTIKUM
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <h1 style="margin:0 0 12px;font-size:18px;font-weight:700;color:#0F172A;">
                                Halo{{ !empty($userName) ? ', ' . $userName : '' }}!
                            </h1>
                            <p style="margin:0 0 14px;font-size:14px;line-height:1.6;color:#374151;">
                                Kami menerima permintaan untuk mengatur ulang kata sandi akun <strong>ASSISTIN</strong> Anda. Klik tombol di bawah ini untuk membuat kata sandi baru:
                            </p>

                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin:24px 0;">
                                <tr>
                                    <td align="center" bgcolor="#155DFC" style="border-radius:8px;">
                                        <a href="{{ $url }}"
                                           style="display:inline-block;padding:12px 24px;font-size:14px;font-weight:700;color:#FFFFFF;text-decoration:none;">
                                            Atur Ulang Kata Sandi
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 12px;font-size:13px;line-height:1.6;color:#4B5563;">
                                Tautan reset kata sandi ini berlaku selama <strong>{{ $expireMinutes }} menit</strong>. Jika Anda tidak merasa meminta pengaturan ulang kata sandi, abaikan saja email ini—akun Anda tetap aman.
                            </p>

                            <hr style="border:0;border-top:1px solid #E5E7EB;margin:22px 0;">

                            <p style="margin:0 0 6px;font-size:12px;line-height:1.5;color:#6B7280;">
                                Jika tombol di atas tidak berfungsi, salin dan tempel tautan berikut ke browser Anda:
                            </p>
                            <p style="margin:0;font-size:12px;line-height:1.5;word-break:break-all;color:#155DFC;">
                                <a href="{{ $url }}" style="color:#155DFC;">{{ $url }}</a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 32px;background-color:#F8FAFC;border-top:1px solid #E5E7EB;font-size:12px;color:#6B7280;text-align:center;">
                            ASSISTIN · Portal Asisten Praktikum
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
