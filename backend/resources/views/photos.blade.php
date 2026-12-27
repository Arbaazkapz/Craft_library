@if(App\Photos::enabled())
<details><summary>Google Photos</summary>
<form action="/photos/start" target="_blank" method="post">@csrf<button>Select videos</button></form>
<p>Choose up to five ready videos with the same licence and creator, then refresh this page.</p>
@if(session('picker'))
<form action="/photos/import" method="post">@csrf
<label>Creator<select name="creator_id">@foreach($creators as $c)<option value="{{$c->id}}">{{$c->name}}</option>@endforeach</select></label>
<label>Licence scope<input name="scope" required></label><label>Description<input name="alt" required></label><label>Licence evidence<textarea name="evidence" required></textarea></label>
<label><input type="checkbox" name="consent" required> I own or have rights to copy and distribute every selected video.</label><button>Import selected videos</button></form>
<form action="/photos/disconnect" method="post">@csrf<button>Disconnect and revoke</button></form>
@endif</details>
@endif
