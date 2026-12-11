<?php

namespace App\Http\Controllers;

use App\Http\Requests\FilterRequest;
use App\Http\Requests\RegisterLetterRequest;
use App\Models\IncomingLetter;
use App\Models\OutgoingLetter;
use App\Services\Audit;
use App\Services\PrivateFiles;
use App\Services\LetterNumberService;
use App\Services\LetterRenderService;
use App\Services\SequenceService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class RegisterLetterController extends Controller
{
    private function incoming(): bool
    {
        return request()->routeIs('incoming.*');
    }

    private function model()
    {
        return $this->incoming() ? new IncomingLetter : new OutgoingLetter;
    }

    private function context(): array
    {
        return $this->incoming() ? ['prefix' => 'incoming', 'title' => 'Surat masuk', 'party' => 'sender', 'label' => 'Pengirim'] : ['prefix' => 'outgoing', 'title' => 'Surat keluar', 'party' => 'destination', 'label' => 'Tujuan'];
    }

    public function index(FilterRequest $request)
    {
        $context = $this->context();
        $date = $this->incoming() ? 'received_date' : 'letter_date';
        $query = $this->model()->newQuery()
            ->when($request->validated('q'), function ($query, $term) use ($context) {
                $like = '%'.$term.'%';
                $query->where(fn ($q) => $q->where('letter_number', 'like', $like)->orWhere('subject', 'like', $like)->orWhere($context['party'], 'like', $like));
            })
            ->when($request->validated('from'), fn ($q, $v) => $q->whereDate($date, '>=', $v))
            ->when($request->validated('until'), fn ($q, $v) => $q->whereDate($date, '<=', $v));

        return view('register.index', $context + ['records' => $query->latest($date)->orderByDesc('id')->paginate(20)->withQueryString()]);
    }

    public function create()
    {
        return view('register.form', $this->context() + ['record' => $this->model()]);
    }

    public function edit(int $record)
    {
        return view('register.form', $this->context() + ['record' => $this->model()->findOrFail($record)]);
    }

    public function save(RegisterLetterRequest $request, ?int $record = null)
    {
        $data = $request->safe()->except(['scan', 'classification_code']);
        $path = $request->file('scan') ? PrivateFiles::store($request->file('scan'), 'register') : null;
        try {
            $old = DB::transaction(function () use ($request, $data, $record, $path) {
                if (! $this->incoming()) {
                    $numbers = app(LetterNumberService::class);
                    if (! $record && $request->boolean('automatic_number')) {
                        [$data['letter_number']] = $numbers->allocate(
                            $request->validated('classification_code'),
                            app(LetterRenderService::class)->settings(),
                            $request->date('letter_date')
                        );
                    } else {
                        $numbers->lockRegister();
                        $numbers->checkManual($data['letter_number'], $record);
                    }
                }
                $model = $record ? $this->model()->lockForUpdate()->findOrFail($record) : $this->model();
                abort_if($model->is_cancelled, 409, 'Surat sudah dibatalkan.');
                $old = $path ? $model->file_path : null;
                if ($path) {
                    $model->file_path = $path;
                }
                if (! $model->exists) {
                    $model->created_by = $request->user()->id;
                    if ($this->incoming()) {
                        $year = (int) substr($data['received_date'], 0, 4);
                        $model->year = $year;
                        $model->agenda_number = app(SequenceService::class)->next('incoming', $year);
                    }
                }
                $model->fill($data)->save();
                Audit::record($record ? 'register.updated' : 'register.created', $model);

                return $old;
            });
        } catch (Throwable $e) {
            PrivateFiles::discard([$path]);
            throw $e;
        }
        PrivateFiles::discard([$old]);

        return redirect()->route($this->context()['prefix'].'.index')->with('status', 'Surat tersimpan.');
    }

    public function download(int $record)
    {
        $model = $this->model()->findOrFail($record);
        abort_unless($model->file_path, 404);

        return Storage::disk('local')->download($model->file_path);
    }

    public function destroy(int $record)
    {
        DB::transaction(function () use ($record) {
            $model = $this->model()->lockForUpdate()->findOrFail($record);
            if (! $model->is_cancelled) {
                $model->update(['is_cancelled' => true]);
                Audit::record('register.cancelled', $model);
            }
        });

        return redirect()->route($this->context()['prefix'].'.index')->with('status','Surat dibatalkan.');
    }
}
