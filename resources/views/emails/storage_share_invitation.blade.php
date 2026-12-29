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
<div style="font-size:12px;font-weight:bold;letter-spacing:1px;color:#64748b;text-transform:uppercase;">File sharing invitation</div>
<h1 style="color:#0f172a;font-size:26px;margin:14px 0;">An item has been shared with you</h1>
<p style="font-size:15px;color:#475569;line-height:1.7;">Hello, <strong>{{ $sender_name }}</strong> has shared the following item with you using Encore Cloud.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;margin:22px 0;">
<tr><td style="padding:20px;word-break:break-word;">
<p style="margin:0 0 8px;color:#0f172a;font-size:19px;font-weight:bold;">{{ $item_name }}</p>
<p style="margin:0;color:#475569;font-size:14px;line-height:1.7;">{{ $item_type }} &middot; {{ $permission }}<br>Expires: {{ $expires_at }}</p>
</td></tr></table>
<p style="text-align:center;margin:28px 0;"><a href="{{ $share_url }}" style="display:inline-block;background:#0f172a;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:8px;font-size:15px;font-weight:bold;">Open shared item</a></p>
@if($verification_required)
<p style="font-size:13px;color:#64748b;line-height:1.7;">When you open the link, request a verification code sent to your email. No Encore Cloud account is needed.</p>
@else
<p style="font-size:13px;color:#64748b;line-height:1.7;">Sign into your existing EC account to open the Shared section.</p>
@endif
<p style="font-size:12px;color:#64748b;line-height:1.7;word-break:break-all;">If the button does not work, copy this link: {{ $share_url }}</p>
</td></tr>
<tr><td align="center" style="background:#f8fafc;padding:24px;border-top:1px solid #e2e8f0;">
<p style="margin:0 0 6px;color:#0f172a;font-weight:bold;font-size:14px;">Encore Custom</p>
<p style="margin:0;color:#64748b;font-size:12px;">Encore Cloud &mdash; Secure file sharing</p>
</td></tr></table></td></tr></table></body></html>
