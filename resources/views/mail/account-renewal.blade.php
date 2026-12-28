<!DOCTYPE html>
<html>
<head>
    <title>Mavira Health account renew notification.</title>
</head>
<body>
    <p>Hi there!</p>
    <p>As usual, Mavira Health is always happy to help!</p>
    <p>Your account has been re-newed by admin, your account will expire on {{ $user->expire_at?->format('Y-m-d H:i:s') }}.</p>
    <p>Best regards,</p>
    <p>Mavira Health Solutions</p>
</body>
</html>
