<!doctype html><html lang="en"><meta charset="UTF-8"><title>{{$v->title}}</title>
<style>
@page{margin:45pt 45pt 60pt}body{font:11pt/1.42 "DejaVu Sans";color:#252a28;overflow-wrap:break-word}
h1,h2,h3{color:#245544;page-break-after:avoid}h1{font-size:25pt}h2{font-size:16pt;margin:8pt 0}h3{font-size:12pt;margin:6pt 0}p{margin:4pt 0}
.cover{page-break-after:always}.photo{page-break-inside:avoid}img{max-width:490pt;max-height:255pt}small{color:#365149}
table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:7pt;border-bottom:1pt solid #bdd1c3}th,.safety{background:#e8efe8}.safety{padding:10pt}
</style>
<div class="cover">
<small>{{config('app.name')}} / PRINTABLE GUIDE · {{$generated->format('Y-m-d')}} UTC</small>
<h1>{{$v->title}}</h1>
<img alt="{{$pictures[$v->cover]['alt']}}" src="{{$pictures[$v->cover]['uri']}}"><br>
<small>{{$pictures[$v->cover]['credit']}}</small>
<h2>{{$v->difficulty}} · ~{{$v->minutes}} min</h2>
{!! nl2br(e($v->description)) !!}<p>{{$v->outcome}} · {{$v->dimensions}}</p>
@if(isset($steps[0]->details->terms))Terminology · {{$steps[0]->details->terms}}@endif
<p>{{$credit}}</p>{!! nl2br(e($v->notice)) !!}</div>
<h2>Before starting</h2><div class="safety"><strong>Safety</strong> · {!! nl2br(e($v->safety)) !!}</div>
<h2>Materials and tools</h2><table><thead><tr><th>Item</th><th>Quantity</th><th>Unit</th></tr></thead><tbody>
@foreach($materials as $m)<tr><td>{{$m->name}}</td><td>{{$m->quantity}}</td><td>{{$m->unit}}</td></tr>@endforeach
</tbody></table>
@if($v->substitutions)<h3>Substitutions</h3>{!! nl2br(e($v->substitutions)) !!}@endif
@foreach($steps as $s)
<h2>Step {{$s->position}}</h2>
@if($s->image)<div class="photo"><img alt="{{$pictures[$s->image]['alt']}}" src="{{$pictures[$s->image]['uri']}}"><br><small>{{$pictures[$s->image]['alt']}} · {{$pictures[$s->image]['credit']}}</small></div>@endif
<p>{!! nl2br(e($s->instruction)) !!}</p>
@foreach($s->details as $k=>$d)<p><strong>{{ucfirst($k)}}</strong> · {!! nl2br(e($d)) !!}</p>@endforeach
@endforeach
@if($v->troubleshooting)<h3>Troubleshooting</h3>{!! nl2br(e($v->troubleshooting)) !!}@endif
@if($v->finishing)<h3>Finishing</h3>{!! nl2br(e($v->finishing)) !!}@endif
</html>
