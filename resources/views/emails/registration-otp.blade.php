<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Verifikasi Email</title></head>
<body style="font-family:Arial,sans-serif;background:#0f172a;color:#e2e8f0;padding:32px">
    <div style="max-width:560px;margin:auto;background:#1e293b;border:1px solid #334155;border-radius:20px;padding:32px">
        <h1 style="color:#fff;margin-top:0">Klean Glass Laundry</h1>
        <p>Halo {{ $name }},</p>
        <p>Gunakan kode berikut untuk memverifikasi email pendaftaran Anda:</p>
        <p style="font-size:32px;letter-spacing:10px;font-weight:bold;color:#60a5fa">{{ $code }}</p>
        <p>Kode berlaku selama 5 menit. Jangan bagikan kode ini kepada siapa pun.</p>
        <p style="color:#94a3b8">Jika Anda tidak merasa mendaftar, abaikan email ini.</p>
    </div>
</body>
</html>
