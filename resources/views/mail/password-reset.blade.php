@extends('mail.layout', ['preheader' => 'Set a new password for the Henna Box admin panel'])
@section('body')
    <h1 style="margin:0;font-family:'Rozha One',Georgia,serif;font-size:28px;font-weight:normal;line-height:1.2;">Set a new password</h1>
    <p style="margin:14px 0 0;">Someone asked to reset the password for the Henna Box admin panel for this email address.</p>
    @include('mail.partials-button', ['url' => $url, 'label' => 'Set a new password'])
    <p style="margin:14px 0 0;font-size:13px;color:#724f5c;">This link works for {{ $minutes }} minutes. If you did not ask for it, you can ignore this email; your password stays the same.</p>
@endsection
