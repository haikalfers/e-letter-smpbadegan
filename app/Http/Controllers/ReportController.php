<?php

namespace App\Http\Controllers;

use App\Http\Requests\FilterRequest;
use App\Models\ActivityLog;
use App\Models\LetterRequest;
use App\Models\LetterType;

class ReportController extends Controller
{
    public function report(FilterRequest $request)
    {
        $query = LetterRequest::query()->join('letter_types', 'letter_types.id', '=', 'letter_requests.letter_type_id')
            ->selectRaw('DATE(submitted_at) as period, letter_types.name as type_name, status, COUNT(*) as total')
            ->when($request->validated('type'), fn ($q, $v) => $q->where('letter_type_id', $v))
            ->when($request->validated('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->validated('from'), fn ($q, $v) => $q->whereDate('submitted_at', '>=', $v))
            ->when($request->validated('until'), fn ($q, $v) => $q->whereDate('submitted_at', '<=', $v))
            ->groupByRaw('DATE(submitted_at), letter_type_id, letter_types.name, status')->orderByDesc('period')->orderBy('type_name')->orderBy('status')
            ->toBase();
        if ($request->routeIs('reports.csv')) {
            return response()->streamDownload(function () use ($query) {
                $file = fopen('php://output', 'w');
                fwrite($file, "\xEF\xBB\xBF");
                fputcsv($file, ['Tanggal', 'Jenis surat', 'Status', 'Jumlah'], ';', '"', '');
                foreach ($query->cursor() as $row) {
                    $name = preg_match('/^[\s]*[=+@-]/u', $row->type_name) ? "'".$row->type_name : $row->type_name;
                    fputcsv($file, [$row->period, $name, str_replace('_', ' ', $row->status), $row->total], ';', '"', '');
                }
                fclose($file);
            }, 'rekap-surat.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('administration.reports', ['rows' => $query->paginate(25)->withQueryString(), 'types' => LetterType::withTrashed()->orderBy('name')->get()]);
    }

    public function activity(FilterRequest $request)
    {
        $logs = ActivityLog::with('actor')->when($request->validated('action'), fn ($q, $v) => $q->where('action', $v))
            ->when($request->validated('q'), fn ($q, $v) => $q->whereHas('actor', fn ($p) => $p->where('name', 'like', '%'.$v.'%')))
            ->when($request->validated('from'), fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->validated('until'), fn ($q, $v) => $q->whereDate('created_at', '<=', $v));

        return view('administration.activity',['logs' => $logs->latest('id')->paginate(25)->withQueryString(), 'actions' => ActivityLog::distinct()->pluck('action')]);
    }
}
