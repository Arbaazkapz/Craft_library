@extends('layout')
@section('body')
<article style="max-width:430px;margin:9vh auto"><small>EDITORIAL ACCESS</small><h1>Staff sign in</h1><form method="post" action="/login">@csrf
<label>Email<input required type="email" name="email" autocomplete="username"></label>
<label>Password<input required type="password" name="password" autocomplete="current-password"></label><button>Open studio</button></form></article>
@endsection
