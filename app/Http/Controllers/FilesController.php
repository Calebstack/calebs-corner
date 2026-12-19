<?php

namespace App\Http\Controllers;

use App\Models\StoredFile;
use Illuminate\Support\Facades\Storage;

class FilesController extends Controller
{
    public function index()
    {
        return view('app.files.index', ['files' => StoredFile::latest()->paginate(20)]);
    }

    public function download(StoredFile $file)
    {
        abort_unless(Storage::disk('local')->exists($file->path), 404, 'File not found on disk.');

        return Storage::disk('local')->download($file->path, $file->name);
    }

    public function destroy(StoredFile $file)
    {
        Storage::disk('local')->delete($file->path);
        $file->delete();

        return back()->with('success', 'File deleted.');
    }
}
