<?php

namespace App\Http\Controllers;

use App\Http\Requests\IssueRequest;
use App\Models\LetterRequest;
use App\Services\IssueService;
use App\Services\Letterhead;
use App\Services\LetterRenderService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class IssueController extends Controller
{
    public function preview(LetterRequest $letter, LetterRenderService $render)
    {
        Gate::authorize('process', $letter);
        abort_unless(in_array($letter->status->value, ['diajukan', 'diproses']), 409);
        $snapshot = $render->snapshot($letter, '[Nomor saat terbit]', now(), $render->settings());

        return view('letters.preview', ['letter' => $letter, 'snapshot' => Letterhead::resolve($snapshot)]);
    }

    public function issue(IssueRequest $request, LetterRequest $letter, IssueService $service)
    {
        Gate::authorize('process', $letter);
        $service->issue($letter, $request->user());

        return redirect()->route('requests.show', $letter)->with('status', 'Surat berhasil diterbitkan.');
    }

    public function reissue(LetterRequest $letter, IssueService $service)
    {
        Gate::authorize('process', $letter);
        $service->reissue($letter);

        return back()->with('status', 'PDF diterbitkan ulang.');
    }

    public function download(LetterRequest $letter)
    {
        Gate::authorize('download', $letter);

        return Storage::disk('local')->download($letter->pdf_path, $letter->ticket_code.'.pdf', ['Content-Type' => 'application/pdf']);
    }
}
