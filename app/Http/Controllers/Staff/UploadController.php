<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class UploadController extends Controller
{
    /** Unggah gambar untuk soal/stimulus. Disimpan di public/uploads agar jalan di shared hosting tanpa symlink. */
    public function image(Request $request)
    {
        $request->validate(['image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048']]);
        $file = $request->file('image');
        $dir = 'uploads/'.now()->format('Y/m');
        $name = Str::random(24).'.'.strtolower($file->getClientOriginalExtension() === 'jpeg' ? 'jpg' : $file->extension());
        $file->move(public_path($dir), $name);

        // Path relatif supaya tetap valid saat pindah dari lokal ke domain produksi
        return response()->json(['url' => '/'.$dir.'/'.$name]);
    }
}
