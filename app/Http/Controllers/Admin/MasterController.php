<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

/** Basis CRUD data master (kategori, merek, jenis layanan). */
abstract class MasterController extends Controller
{
    /** @return class-string<Model> */
    abstract protected function model(): string;

    /** @return array{title:string,route:string,fields:array<string,array{label:string,type:string}>} */
    abstract protected function meta(): array;

    abstract protected function rules(?Model $record): array;

    /** Cek apakah data masih dipakai oleh transaksi/perangkat sebelum dihapus. */
    protected function inUseMessage(Model $record): ?string
    {
        return null;
    }

    public function index(Request $request)
    {
        $m = $this->model();
        $items = $m::query()
            ->when($request->query('q'), fn ($q, $t) => $q->where('name', 'like', '%'.addcslashes($t, '%_\\').'%'))
            ->orderBy('name')->paginate(12)->withQueryString();

        return view('admin.master.index', ['items' => $items, 'meta' => $this->meta()]);
    }

    public function store(Request $request)
    {
        $m = $this->model();
        $m::create($request->validate($this->rules(null)) + ['is_active' => true]);

        return back()->with('status', $this->meta()['title'].' berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $record = ($this->model())::findOrFail($id);
        $record->update($request->validate($this->rules($record)));

        return back()->with('status', $this->meta()['title'].' berhasil diperbarui.');
    }

    public function toggle(int $id)
    {
        $record = ($this->model())::findOrFail($id);
        $record->update(['is_active' => ! $record->is_active]);

        return back()->with('status', 'Status '.$this->meta()['title'].' diperbarui.');
    }

    public function destroy(int $id)
    {
        $record = ($this->model())::findOrFail($id);

        if ($reason = $this->inUseMessage($record)) {
            return back()->withErrors(['delete' => $reason]);
        }

        try {
            $record->delete();
        } catch (QueryException) {
            return back()->withErrors(['delete' => $this->meta()['title'].' tidak dapat dihapus karena masih digunakan oleh data lain.']);
        }

        return back()->with('status', $this->meta()['title'].' berhasil dihapus.');
    }
}
