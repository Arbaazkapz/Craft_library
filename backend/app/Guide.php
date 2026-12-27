<?php

namespace App;

use Dompdf\Dompdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Guide
{
    public static function render($v, \DateTimeInterface $generated): string
    {
        Studio::check($v->state === 'approved' && $v->paid, 'Requires approved guide.');
        Studio::complete($v);
        $parts = Studio::parts($v->id);
        $pictures = [];
        foreach ($parts['steps']->pluck('image')->push($v->cover)->filter()->unique() as $id) {
            $asset = DB::table('media')->find($id);
            $bytes = Storage::get($asset->path);
            Studio::check($bytes && hash('sha256', $bytes) === $asset->digest, 'Image missing or changed.');
            $pictures[$id] = ['uri' => 'data:image/jpeg;base64,'.base64_encode($bytes), 'alt' => $asset->alt, 'credit' => DB::table('creators')->find($asset->creator_id)->credit];
        }
        $credit = DB::table('creators')->find($v->creator_id)->credit;
        $html = view('guide', compact('v', 'pictures', 'credit', 'generated') + $parts)->render();
        $pdf = new Dompdf;
        $pdf->setPaper('A4');
        $pdf->loadHtml($html);
        $pdf->render();
        $canvas = $pdf->getCanvas();
        $canvas->get_cpdf()->fileIdentifier = substr(hash('sha256', $html), 0, 32);
        $canvas->get_cpdf()->addInfo('CreationDate', 'D:'.$generated->format('YmdHis').'Z');
        $canvas->get_cpdf()->addInfo('ModDate', 'D:'.$generated->format('YmdHis').'Z');
        $canvas->page_text(46, 805, 'Guide '.$v->id.'    /    Revision '.$v->revision.'                                                {PAGE_NUM} of {PAGE_COUNT}', $pdf->getFontMetrics()->getFont('Helvetica'), 10, [.18, .32, .26]);

        return $pdf->output();
    }
}
