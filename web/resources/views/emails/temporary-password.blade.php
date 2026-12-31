<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<body style="margin:0;padding:24px;background:#f4f7fb;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <div style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:16px;padding:32px;">
        <h2 style="margin:0 0 16px;color:#0f2a4a;">HealthDesk</h2>
        <p style="font-size:15px;line-height:1.6;">{{ __('mail.temp_password_intro', ['name' => $user->name]) }}</p>

        <p style="margin:22px 0 6px;font-size:13px;color:#6b7280;">{{ __('mail.temp_password_label') }}</p>
        <div style="font-family:Menlo,Consolas,monospace;font-size:22px;letter-spacing:2px;background:#e6f7f5;border:1px solid #99f6e4;border-radius:12px;padding:14px 18px;text-align:center;color:#0f2a4a;">{{ $password }}</div>

        <p style="font-size:14px;line-height:1.6;margin-top:20px;">{{ __('mail.temp_password_valid', ['minutes' => $minutes]) }}</p>
        <p style="font-size:14px;line-height:1.6;">{{ __('mail.temp_password_change') }}</p>
        <p style="font-size:12px;line-height:1.6;color:#6b7280;margin-top:24px;">{{ __('mail.temp_password_ignore') }}</p>
    </div>
</body>
</html>
