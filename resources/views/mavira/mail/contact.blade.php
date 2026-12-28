<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Mavira Health enquiry</title></head>
<body style="font-family: Arial, sans-serif; color: #183E55;">
    <h2 style="color:#0B52CC; margin:0 0 12px;">New enquiry from the Mavira Health website</h2>
    <table cellpadding="4" cellspacing="0">
        <tr><th align="right" valign="top">Name:</th><td>{{ $senderName }}</td></tr>
        <tr><th align="right" valign="top">Email:</th><td>{{ $senderEmail }}</td></tr>
        <tr><th align="right" valign="top">Organisation:</th><td>{{ $organisation ?: '—' }}</td></tr>
        <tr><th align="right" valign="top">Message:</th><td>{!! nl2br(e($body)) !!}</td></tr>
    </table>
    <p style="color:#5F7383; font-size:12px; margin-top:18px;">Reply to this email to answer {{ $senderName }} directly.</p>
</body>
</html>
