<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Craft Library account</title>
<style>body{margin:8vh auto;padding:1rem;max-width:28rem;font:1.1rem/1.6 system-ui;color:#193c35}input,button{display:block;padding:.6em;font:inherit;margin-bottom:1em}button{background:#193c35;color:white}</style>
<h1>{{ $purpose==='reset'?'Reset your password':'Verify your email' }}</h1>
@if($errors->any())<p>Please reopen your original link. {{$errors->first()}}</p>@endif
<form method="post">@csrf<input type="hidden" name="secret" id="key">
<p>Choose your password here to finish.</p>
<label>New password (12 characters minimum, 72 bytes maximum)<input autocomplete="new-password" required type="password" name="password" minlength="12"></label>
<label>Repeat password<input autocomplete="new-password" required type="password" name="password_confirmation"></label>
<button id="submitButton" disabled>Confirm</button></form><noscript>Enable JavaScript to use this link.</noscript>
<script>const key=document.getElementById('key');key.value=location.hash.slice(1);history.replaceState(null,'',location.pathname);document.getElementById('submitButton').disabled=!/^[a-f0-9]{64}$/.test(key.value)</script></html>
