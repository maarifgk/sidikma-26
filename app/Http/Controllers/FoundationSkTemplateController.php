<?php

namespace App\Http\Controllers;

use App\Models\FoundationSkTemplate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class FoundationSkTemplateController extends Controller
{
    /** Preview template: tidak menyentuh nomor maupun dokumen. */
    public function preview(FoundationSkTemplate $template)
    {
        Gate::authorize('view', $template);

        $pdf = Pdf::loadView('foundation-sk.pdf', ['template' => $template])
            ->setPaper(strtolower((string) ($template->paper_size ?: 'A4')), $template->orientation === 'landscape' ? 'landscape' : 'portrait');

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.Str::slug($template->name ?: 'template-sk').'.pdf"',
        ]);
    }
}
