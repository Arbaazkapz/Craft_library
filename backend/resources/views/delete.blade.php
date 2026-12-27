@extends('layout')
@section('body')
<article style="max-width:540px;margin:auto"><h1>Delete your account</h1>
<p>Confirm your password to revoke all sessions and queue removal of your profile, saved projects and progress. Purchase records may be retained for reconciliation. Remove downloads on other devices by clearing local app data.</p>
<form method="post" action="/delete-account">@csrf
<label>Email<input type="email" name="email" required></label><label>Password<input autocomplete="current-password" type="password" name="password" required></label>
<label><input type="checkbox" name="confirm" required> I understand that deletion is permanent.</label>
<button>Request permanent deletion</button></form></article>
@endsection
