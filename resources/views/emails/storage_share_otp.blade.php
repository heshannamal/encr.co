<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Encore Cloud</title></head>
<body style="margin:0;padding:0;background:#eef2f7;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef2f7;padding:30px 12px;">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:620px;background:#ffffff;border-radius:18px;overflow:hidden;">
<tr><td align="center" style="background:#0f172a;padding:28px 25px;">
<img src="{{ $logo_url }}" alt="Encore Custom" width="180" style="max-width:180px;height:auto;">
<div style="color:#cbd5e1;font-size:13px;margin-top:10px;">Encore Cloud</div>
</td></tr>
<tr><td style="padding:36px 32px;">
<div style="font-size:12px;font-weight:bold;letter-spacing:1px;color:#64748b;text-transform:uppercase;">Security verification</div>
<h1 style="color:#0f172a;font-size:26px;margin:14px 0;">Your verification code</h1>
<p style="font-size:15px;color:#475569;line-height:1.7;">Enter the following one-time code on the Encore Cloud sharing page to access your shared files.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;margin:24px 0;">
<tr><td align="center" style="padding:24px;">
<div style="font-size:35px;letter-spacing:7px;color:#0f172a;font-weight:bold;">{{ $otp_code }}</div>
<p style="margin:12px 0 0;color:#64748b;font-size:13px;">Expires in {{ $expires_mins }} minutes</p>
</td></tr></table>
<p style="padding:15px;background:#fff7ed;border-radius:8px;color:#9a3412;font-size:13px;line-height:1.7;">Do not share this code with anyone. Encore will never ask you to send this code to another person. If you did not request it, ignore this message.</p>
</td></tr>
<tr><td align="center" style="background:#f8fafc;padding:24px;border-top:1px solid #e2e8f0;">
<p style="margin:0 0 6px;color:#0f172a;font-weight:bold;font-size:14px;">Encore Custom</p>
<p style="margin:0;color:#64748b;font-size:12px;">Encore Cloud &mdash; Secure file sharing</p>
</td></tr></table></td></tr></table></body></html>
