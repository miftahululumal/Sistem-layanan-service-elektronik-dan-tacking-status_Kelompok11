<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->paginate(15),
        ]);
    }

    public function read(Request $request, int $id)
    {
        // Query ter-scope ke user yang login => notifikasi orang lain = 404 (anti-IDOR)
        $n = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $n->update(['read_at' => $n->read_at ?? now()]);

        if ($n->url && Str::startsWith($n->url, url('/'))) {
            return redirect($n->url);
        }

        return back();
    }

    public function readAll(Request $request)
    {
        $request->user()->notifications()->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
