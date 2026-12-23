<!DOCTYPE html>
<html lang="{{ $language }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="margin: 0; padding: 32px 16px; background: #f8fafc; font-family: -apple-system, 'Segoe UI', Roboto, Arial, sans-serif; color: #1e293b;">
    <div style="max-width: 560px; margin: 0 auto; padding: 32px; background: #ffffff; border-radius: 12px;">
        <p style="margin: 0 0 24px; font-size: 16px; line-height: 1.6;">{{ __('messages.newsletter.unsubscribe_mail_body', [], $language) }}</p>
        <p style="margin: 0 0 24px;">
            <a href="{{ $url }}" style="display: inline-block; padding: 12px 24px; background: #00346f; color: #ffffff; border-radius: 999px; text-decoration: none; font-weight: 600;">{{ __('messages.newsletter.unsubscribe_form_submit', [], $language) }}</a>
        </p>
        <p style="margin: 0; font-size: 14px; line-height: 1.6; color: #64748b;">{{ __('messages.newsletter.unsubscribe_mail_ignore', [], $language) }}</p>
    </div>
</body>
</html>
