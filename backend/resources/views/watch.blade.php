<!DOCTYPE html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{$v->title}}</title>
<style>body{font:17px/1.5 system-ui;background:#f7f5f0;color:#252a28;margin:5% auto;padding:0 4%;max-width:940px}iframe,video{border:none;width:100%;aspect-ratio:16/9;min-height:200px;min-width:200px}a{color:#245544;display:inline-block;padding:12px 0}</style>
<h1>{{$v->title}}</h1><p>{{$asset->credit}}</p>
@if($asset->kind==='youtube')
@if($asset->embed_status==='allowed')
<iframe src="https://www.youtube.com/embed/{{Str::after($asset->url,'?v=')}}" referrerpolicy="strict-origin-when-cross-origin" title="{{$asset->alt}}" allowfullscreen></iframe>
@endif
<p>Playback restricted or unavailable? <a href="{{$asset->url}}">Open on YouTube</a></p>
@elseif($asset->kind==='video')
<video playsinline controls preload="metadata" src="{{$asset->url}}" aria-label="{{$asset->alt}}"></video><a href="{{$asset->url}}">Open video directly</a>
@else
@if($asset->embed_status==='allowed'&&App\Embed::instagram($asset->url))
<blockquote class="instagram-media" data-instgrm-permalink="{{$asset->url}}" data-instgrm-version="14"><a href="{{$asset->url}}">View on Instagram</a></blockquote><script async src="https://www.instagram.com/embed.js"></script>
@else<p>Embedding unavailable. Open the post on Instagram if accessible.</p>@endif
<a href="{{$asset->url}}">Open original on Instagram</a>
@endif
@if($asset->profile && in_array(parse_url($asset->profile,PHP_URL_HOST),['www.youtube.com','www.instagram.com'],true))<p><a href="{{$asset->profile}}">Creator profile</a></p>@endif
<p>Return to your tutorial to continue where you left off.</p></html>
