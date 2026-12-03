<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>New demo request</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #1f2937; line-height: 1.5;">
    <h2 style="margin: 0 0 8px;">New demo request</h2>
    <p style="margin: 0 0 16px; color: #6b7280;">Received {{ $demoRequest->created_at?->format('d M Y, H:i') }} from the website.</p>

    <table cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; max-width: 560px;">
        <tr><td style="font-weight: bold; width: 140px;">Name</td><td>{{ $demoRequest->name }}</td></tr>
        <tr><td style="font-weight: bold;">Institute</td><td>{{ $demoRequest->institute_name }}</td></tr>
        <tr><td style="font-weight: bold;">Email</td><td><a href="mailto:{{ $demoRequest->email }}">{{ $demoRequest->email }}</a></td></tr>
        <tr><td style="font-weight: bold;">Phone</td><td>{{ $demoRequest->phone ?: '—' }}</td></tr>
        <tr><td style="font-weight: bold;">Role</td><td>{{ $demoRequest->role ?: '—' }}</td></tr>
        <tr><td style="font-weight: bold; vertical-align: top;">Message</td><td style="white-space: pre-line;">{{ $demoRequest->message ?: '—' }}</td></tr>
    </table>

    <p style="margin-top: 24px;">
        <a href="{{ url('/platform/demo-requests') }}" style="display: inline-block; padding: 10px 16px; border-radius: 8px; background: #4f46e5; color: #ffffff; text-decoration: none; font-weight: bold;">
            Open in platform console
        </a>
    </p>
</body>
</html>
