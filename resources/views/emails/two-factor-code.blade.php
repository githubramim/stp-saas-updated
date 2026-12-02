<x-mail::message>
# Two-factor verification

Your one-time verification code is:

**{{ $code }}**

This code expires in {{ config('security.two_factor.ttl_minutes') }} minutes. If you did not try to sign in, ignore this email and change your password.
</x-mail::message>
