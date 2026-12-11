<?php

namespace App\Http\Controllers;

use App\Http\Requests\LetterTypeRequest;
use App\Models\LetterType;
use App\Services\Audit;
use App\Services\LetterRenderService;
use Illuminate\Support\Facades\DB;

class LetterTypeController extends Controller
{
    public function index()
    {
        return view('types.index', ['types' => LetterType::orderBy('sort_order')->orderBy('name')->paginate(20)]);
    }

    public function create()
    {
        return $this->edit(new LetterType(['is_active' => true, 'sort_order' => 0, 'fields_schema' => []]));
    }

    public function edit(LetterType $type)
    {
        return view('types.form', ['type' => $type, 'sample' => $type->exists ? app(LetterRenderService::class)->sample($type) : '']);
    }

    public function store(LetterTypeRequest $request)
    {
        return $this->update($request, new LetterType);
    }

    public function update(LetterTypeRequest $request, LetterType $type)
    {
        DB::transaction(function () use ($type, $request) {
            $type->fill($request->validated())->save();
            Audit::record('type.saved', $type);
        });

        return redirect()->route('types.edit', $type)->with('status', 'Jenis surat tersimpan.');
    }

    public function preview(LetterTypeRequest $request)
    {
        $type = new LetterType($request->validated());

        return view('types.draft', ['sample' => app(LetterRenderService::class)->sample($type)]);
    }

    public function destroy(LetterType $type)
    {
        DB::transaction(function () use ($type) {
            $type->delete();
            Audit::record('type.deleted', $type);
        });

        return redirect()->route('types.index')->with('status', 'Jenis surat dihapus.');
    }
}
