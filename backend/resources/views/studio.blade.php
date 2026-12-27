@extends('layout')
@section('body')
@php($role=auth()->user()->role)
@if(in_array($role,['support','owner']))
<details><summary>Purchase lookup · last 100</summary>@forelse($purchases as $p)<p>#{{$p->id}} · User {{$p->user_id}} · Guide {{$p->guide_id}} · {{$p->state}} · {{$p->updated_at}}</p>@empty No transactions @endforelse</details>
@endif
@if($role==="owner")<details><summary>Advertising controls · delivery disabled</summary><form action="/controls/ads" method="post">@csrf<input type="hidden" name="enabled" value="0"><input type="hidden" name="placement" value="master"><button>Disable all placements</button></form></details>@endif
@if(isset($versions))
@php($edit=in_array($role,['editor','owner']))
<div class="grid"><aside>
<article><small>CATALOGUE · {{$live->count()}} LIVE</small><h2>Projects</h2>
@if($edit)<a class="btn" href="/studio">＋ New project</a>@endif
<form method="get" action="/studio"><label>Title or exact status<input name="filter" value="{{$filter}}"></label><button>Filter</button> <a href="/studio">Clear</a></form>
@if($versions->previousPageUrl())<a href="{{$versions->previousPageUrl()}}">Previous</a>@endif
Page {{$versions->currentPage()}} of {{$versions->lastPage()}}
@if($versions->nextPageUrl())<a href="{{$versions->nextPageUrl()}}">Next</a>@endif
<nav>@foreach($versions as $x)<a class="{{$v?->id===$x->id?'active':''}}" href="/studio/{{$x->id}}">{{$x->title}}<small>v{{$x->revision}} · {{str_replace('_',' ',$x->state)}}</small></a>@endforeach</nav></article>
@if($edit)
<details><summary>Add subcategory</summary><form method="post" action="/studio/section">@csrf
<label>Category<select name="category_id">@foreach($categories as $c)<option value="{{$c->id}}">{{$c->name}}</option>@endforeach</select></label><label>Section name<input name="name" required></label><button>Add</button></form></details>
<details><summary>Add creator</summary><form method="post" action="/studio/creator">@csrf
@foreach(['name','credit','profile','contact'] as $k)<label>{{ucfirst($k)}}<input name="{{$k}}" @required(in_array($k,['name','credit']))></label>@endforeach<button>Add</button></form></details>
@endif
@if(in_array($role,['media','owner']))
@include('photos')
<details><summary>Add media</summary><form enctype="multipart/form-data" method="post" action="/studio/media">@csrf
<label>Creator<select name="creator_id" required>@foreach($creators as $c)<option value="{{$c->id}}">{{$c->name}}</option>@endforeach</select></label>
<label>Photo or MP4 / MOV<input type="file" name="file"></label><label>Or YouTube / Instagram URL<input name="source" type="url"></label>
<label>Documented licence scope<input required name="scope" maxlength="240"></label><label>First invalid date<input type="date" name="valid_until"></label><label><input type="checkbox" name="embed"> Provider embedding confirmed</label><label>Accessible description<input required name="alt"></label><label>Licence record, owner & permitted uses<textarea required name="evidence"></textarea></label>
<label><input type="checkbox" required name="consent"> I have permission to add this asset.</label><button>Add asset</button></form></details>
@endif
<details><summary>Media & rights · {{$assets->count()}}</summary>@foreach($assets as $a)<p>#{{$a->id}} {{$a->kind}} · {{$a->alt}} · {{$creators->firstWhere('id',$a->creator_id)->name ?? $a->creator_id}}<br>{{$a->evidence}} @if($a->status==='ready')<a target="_blank" rel="noopener" href="/inspect/media/{{$a->id}}">Inspect</a>@else {{$a->status}} @if($a->status==='failed'&&in_array($role,['owner','media']))<form method="post" action="/studio/retry/{{$a->id}}">@csrf<button>Retry processing</button></form>@endif @endif</p>
@if($a->withdrawn_at)<strong>Permission withdrawn</strong>
@elseif(in_array($role,['rights','owner']))<form method="post" action="/studio/withdraw/{{$a->id}}">@csrf<label><input type="checkbox" name="confirm" required> Suppress every affected version and guide</label><button>Withdraw permission</button></form>@endif
@endforeach</details>
@if($role==='owner')<details><summary>Recent audit</summary>@foreach($audit as $a)<p>{{$a->created_at}} · Staff {{$a->actor}} · {{$a->action}} #{{$a->subject}}</p>@endforeach</details>@endif
</aside><section>
<h1>{{$v?->title??($edit?'New project':'Review desk')}}</h1>
@if($v)
@if(isset($live[$v->project_id]))<a href="/studio/{{$live[$v->project_id]}}">Currently published revision #{{$live[$v->project_id]}}</a>@else<p>No published revision</p>@endif
<article><small>REVISION {{$v->revision}} · {{strtoupper(str_replace('_',' ',$v->state))}}</small>
<h2>Review evidence</h2>
@foreach($assets->whereIn('id',$steps->pluck('image')->merge($steps->pluck('video_id'))->push($v->cover,$v->video)->filter()) as $asset)
<p>#{{$asset->id}} · {{$asset->kind}} · {{$creators->firstWhere('id',$asset->creator_id)?->credit}} · {{$asset->scope}} · {{$asset->valid_until??'No expiry entered'}} · {{$asset->evidence}}</p>
@if($asset->kind==='image')<img src="/inspect/media/{{$asset->id}}" alt="{{$asset->alt}}">@elseif($asset->status==='ready')<a href="/inspect/media/{{$asset->id}}" target="_blank" rel="noopener">Inspect {{$asset->source_id??$asset->alt}}</a>@endif
@endforeach
@foreach($reviews as $rev)<p>{{$rev->action}} · #{{$rev->reviewer}} · {{$rev->created_at}}<br>{{$rev->notes}} {{$rev->tested_on}} {{$rev->materials_used}}</p>@endforeach
@if($guide)<a href="/inspect/guides/{{$guide->id}}" target="_blank">Inspect PDF · {{$guide->sku}}</a>
@elseif($edit&&$v->paid&&$v->state==='approved')<form method="post" action="/studio/pdf/{{$v->id}}">@csrf<label>Unique Play product ID<input required name="sku"></label><button>Generate PDF</button></form>@endif
@php($flow=App\Studio::FLOW[$v->state]??null)
@if($flow&&in_array($role,['owner',$flow[0]]))
<form method="post" action="/studio/review/{{$v->id}}">@csrf<input type="hidden" name="state" value="{{$v->state}}">
<label>Review notes, evidence or corrections<textarea name="notes" minlength="5" required></textarea></label>
@if($flow[0]==='rights')<label>First day rights are invalid (blank for perpetual)<input name="expires" type="date"></label><label><input type="checkbox" name="rights"> I checked written instructions, creator and each asset for worldwide commercial app use, attribution, links, offline and PDF uses as selected. Agreement references are in my notes.</label>@endif
@if($flow[0]==='reviewer')<label><input type="checkbox" name="confirmed"> {{$flow[1]==='approved'?'I made this version successfully using these instructions and checked safety.':'I approve the technical instructions, required images, quantities and safety guidance.'}}</label>@endif
@if($flow[1]==='approved')<label>Test date<input type="date" name="tested_on"></label><label>Materials actually used<textarea name="materials_used"></textarea></label>@endif
@if($flow[1]==='published'&&$v->paid)<label><input type="checkbox" name="pdf"> I inspected and approve this PDF version.</label>@endif
@if($flow[1]==='published')<label>Optional release time in UTC (blank for immediate publication)<input type="datetime-local" name="schedule"></label>@endif
@if($flow[1]==='published'&&!config('iteration.publishing'))<p>Public publishing is disabled.</p>@else<button>Move to {{str_replace('_',' ',$flow[1])}}</button>@endif
@if($flow[1]!=='archived')<button class="secondary" name="reject" value="1">Request corrections</button>@endif
</form>@endif</article>
@endif
@if($v||$edit)
<form method="post" action="/studio/save">@csrf
<fieldset @disabled(!$edit)><legend>Content · changes create a separate revision</legend>
<input type="hidden" name="project_id" value="{{$v?->project_id}}">
<label>Title<input name="title" required value="{{old('title',$v?->title)}}"></label>
<div class="pair"><label>Section<select name="subcategory_id" id="section" onchange="craftFields()">@foreach($subs as $sub)@php($c=$categories->firstWhere('id',$sub->category_id))<option data-craft="{{$c->craft}}" value="{{$sub->id}}" @selected(old('subcategory_id',$v?->subcategory_id)==$sub->id)>{{$c->name}} / {{$sub->name}}</option>@endforeach</select></label>
<label>Creator<select name="creator_id"><option value="">Unassigned</option>@foreach($creators as $c)<option value="{{$c->id}}" @selected(old('creator_id',$v?->creator_id)==$c->id)>{{$c->name}} · {{$c->credit}}</option>@endforeach</select></label>
<label>Difficulty<select name="difficulty"><option value="">Select level</option>@foreach(['Beginner','Intermediate','Advanced'] as $d)<option @selected(old('difficulty',$v?->difficulty)==$d)>{{$d}}</option>@endforeach</select></label>
<label>Estimated minutes<input type="number" min="1" name="minutes" value="{{old('minutes',$v?->minutes)}}"></label></div>
@foreach(['description','outcome','dimensions','safety','troubleshooting','substitutions','finishing','notice'] as $k)<label>{{ucfirst($k)}}<textarea name="{{$k}}">{{old($k,$v?->$k)}}</textarea></label>@endforeach
@foreach(['cover','video'] as $k)<label>{{ucfirst($k)}}<select name="{{$k}}"><option value="">None</option>@foreach($assets as $a)@if(($k==='cover')===($a->kind==='image')&&$a->status==='ready')<option value="{{$a->id}}" @selected(old($k,$v?->$k)==$a->id)>#{{$a->id}} {{$a->alt}}</option>@endif @endforeach</select></label>@endforeach
<label><input type="checkbox" name="offline" value="1" @checked($v?->offline)> Permit offline text & images</label><label><input type="checkbox" name="paid" value="1" @checked($v?->paid)> Offer paid PDF</label>
@foreach(['materials','steps'] as $name)
<h2>{{ucfirst($name)}}</h2><div id="{{$name}}">
@foreach([...array_values(old($name,$$name->all())),null] as $i=>$row)
@if(!$row)<template id="new-{{$name}}">@endif
<fieldset><div class="pair">
@if($name==='materials')
@foreach(['name','quantity','unit'] as $k)<label>{{ucfirst($k)}}<input required name="materials[{{$i}}][{{$k}}]" value="{{data_get($row,$k)}}"></label>@endforeach
<label><input type="checkbox" name="materials[{{$i}}][tool]" value="1" @checked(data_get($row,'tool'))> Tool</label>
@else
<label>Step video<select name="steps[{{$i}}][video_id]"><option value="">None</option>@foreach($assets->where('kind','!=','image') as $asset)<option value="{{$asset->id}}" @selected(data_get($row,'video_id')==$asset->id)>#{{$asset->id}} {{$asset->kind}} · {{$asset->alt}} · {{$asset->status}}</option>@endforeach</select></label>
<label>Instruction<textarea required name="steps[{{$i}}][instruction]">{{data_get($row,'instruction')}}</textarea></label>
<label>Diagram or photo<select name="steps[{{$i}}][image]"><option value="">None</option>@foreach($assets->where('kind','image') as $a)<option value="{{$a->id}}" @selected(data_get($row,'image')==$a->id)>#{{$a->id}} {{$a->alt}}</option>@endforeach</select></label>
@foreach(App\Studio::FIELDS as $type=>$keys)@foreach($keys as $k)<label data-type="{{$type}}">{{ucfirst($k)}}{{$k==='terms'?' (US / UK)':''}}<input name="steps[{{$i}}][details][{{$k}}]" value="{{data_get($row,'details.'.$k)}}"></label>@endforeach @endforeach
@endif</div>
@if($edit)<button type="button" class="secondary" onclick="this.closest('fieldset').remove()">Remove</button>@endif</fieldset>
@if(!$row)</template>@endif
@endforeach</div>
@if($edit)<button type="button" onclick="addRow('{{$name}}')">＋ Add {{Str::singular($name)}}</button>@endif
@endforeach
</fieldset>@if($edit)<button>Save as new draft</button>@endif</form>@endif
</section></div>
<script>
let index=1000;
function craftFields(){const s=document.querySelector('#section');if(!s)return;document.querySelectorAll('[data-type]').forEach(l=>{l.hidden=l.dataset.type!==s.selectedOptions[0].dataset.craft;l.style.display=l.hidden?'none':'block';l.querySelector('input').disabled=l.hidden})}
function addRow(kind){let row=document.querySelector('#new-'+kind).content.cloneNode(true);index++;row.querySelectorAll('[name]').forEach(i=>i.name=i.name.replace(/\[\d+\]/,'['+index+']'));document.getElementById(kind).append(row);craftFields()}
craftFields()
</script>
@endif
@endsection
