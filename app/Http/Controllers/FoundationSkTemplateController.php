<?php

namespace App\Http\Controllers;

use App\Models\{Employee, FoundationSkBatch, FoundationSkDraft, FoundationSkTemplate, User};
use App\Services\{FoundationSkBatchService, FoundationSkPdfService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class FoundationSkTemplateController extends Controller
{
    /**
     * Preview template: memakai data guru sungguhan (default: guru aktif pertama yang punya sekolah;
     * pilih lain lewat ?user_id=) dan nomor contoh, supaya hasilnya sama dengan PDF akhir.
     * Tidak menyentuh nomor maupun dokumen.
     */
    public function preview(Request $request, FoundationSkTemplate $template, FoundationSkPdfService $pdfService)
    {
        Gate::authorize('view', $template);

        $user = $request->integer('user_id')
            ? User::query()->find($request->integer('user_id'))
            : Employee::query()->where('is_active', true)->whereNotNull('user_id')->whereNotNull('school_id')->orderBy('id')->first()?->user;
        $user?->loadMissing('employee');

        $sampleText = FoundationSkBatch::query()->whereNotNull('nomor_text')->latest()->value('nomor_text');
        $now = now();
        $long = $now->copy()->locale('id')->translatedFormat('j F Y');

        $binary = $pdfService->pdf($template, $user, [
            'periode' => '', 'tahun' => $now->year,
            'nomor_sk' => FoundationSkBatchService::formatNumber(1, 4, $sampleText, $now),
            'teks_nomor_sk' => (string) $sampleText,
            'nomor_urut' => '0001', 'nomor_teks' => FoundationSkBatchService::resolveText($sampleText, $now),
            'tahun_pelajaran' => FoundationSkBatchService::schoolYear($now),
            'tanggal_sk' => $long, 'tanggal_penetapan' => $long,
        ]);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.Str::slug($template->name ?: 'template-sk').'.pdf"',
        ]);
    }

    /** Preview draft: PDF sesuai template dengan data guru; tidak menyimpan apa pun. */
    public function previewDraft(FoundationSkDraft $draft, FoundationSkBatchService $service)
    {
        FoundationSkBatchService::authorize(auth()->user());

        return response($service->previewPdf($draft), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="draft-sk-'.$draft->id.'.pdf"',
        ]);
    }
}
