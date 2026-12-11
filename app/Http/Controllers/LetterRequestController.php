<?php

namespace App\Http\Controllers;

use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Http\Requests\SubmissionRequest;
use App\Http\Requests\TransitionRequest;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\RequestAttachment;
use App\Models\User;
use App\Services\PrivateFiles;
use App\Services\RequestFields;
use App\Services\RequestWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;

class LetterRequestController extends Controller
{
    public function __construct(private RequestWorkflowService $workflow) {}

    public function index()
    {
        return view('requests.index');
    }

    public function create(Request $request)
    {
        $admin = $request->user()->role === Role::Admin;
        $users = $admin ? User::where('is_active', true)->whereIn('role', ['siswa', 'guru'])->orderBy('name')->get(['id', 'name', 'role', 'username']) : collect();
        $owner = $admin ? $users->firstWhere('id', $request->integer('user_id')) : $request->user();
        $types = $owner ? LetterType::where('is_active', true)->whereIn('target_role', ['semua', $owner->role->value])->orderBy('sort_order')->get() : collect();
        $type = $types->firstWhere('id', $request->integer('letter_type_id'));

        return view('requests.form', ['letter' => null, 'fields' => $type ? RequestFields::fields($type) : [], ...compact('admin', 'users', 'owner', 'types', 'type')]);
    }

    public function edit(LetterRequest $letter)
    {
        Gate::authorize('revise', $letter);

        return view('requests.form', ['letter' => $letter, 'owner' => $letter->user, 'type' => $letter->letterType, 'fields' => $letter->submitted_fields ?? RequestFields::fields($letter->letterType)]);
    }

    public function save(SubmissionRequest $request, ?LetterRequest $letter = null)
    {
        $new = [];
        $old = [];
        $data = $request->validated('data', []);
        $attach = function (LetterRequest $record) use ($request, &$new, &$old) {
            foreach ($request->validated('uploads', []) as $key => $file) {
                if (! $file) {
                    continue;
                }
                $path = PrivateFiles::store($file, 'attachments');
                $new[] = $path;
                $attachment = $record->attachments()->firstOrNew(['field_key' => $key]);
                $old[] = $attachment->path;
                $attachment->fill(['original_name' => $file->getClientOriginalName(), 'path' => $path, 'mime_type' => $file->getMimeType(), 'size' => $file->getSize()])->save();
            }
        };
        try {
            if ($letter) {
                $letter = $this->workflow->transition($letter, RequestStatus::Diajukan, $request->user(), null, function ($record) use ($data, $attach) {
                    $record->form_data = $data;
                    $record->submitted_at = now();
                    $attach($record);
                });
            } else {
                $letter = $this->workflow->submit($request->user(), $request->owner, $request->type, $data, $attach);
            }
        } catch (Throwable $exception) {
            PrivateFiles::discard($new);
            throw $exception;
        }
        PrivateFiles::discard($old);

        return redirect()->route('requests.show', $letter)->with('status', 'Pengajuan berhasil dikirim.');
    }

    public function show(LetterRequest $letter)
    {
        Gate::authorize('view', $letter);
        $letter->load('user', 'letterType', 'attachments', 'logs.actor');

        return view('requests.show', compact('letter'));
    }

    public function attachment(RequestAttachment $attachment)
    {
        Gate::authorize('view', $attachment->letterRequest);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function cancel(LetterRequest $letter)
    {
        Gate::authorize('cancel', $letter);
        $this->workflow->transition($letter, RequestStatus::Dibatalkan, auth()->user(), null, function ($locked) {
            Gate::authorize('cancel', $locked);
        });

        return back()->with('status', 'Pengajuan dibatalkan.');
    }

    public function process(TransitionRequest $request, LetterRequest $letter)
    {
        Gate::authorize('process', $letter);
        $this->workflow->transition($letter, RequestStatus::from($request->validated('status')), $request->user(), $request->validated('note'));

        return back()->with('status','Status pengajuan diperbarui.');
    }
}
