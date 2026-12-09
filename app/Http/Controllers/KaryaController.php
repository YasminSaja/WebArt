<?php

namespace App\Http\Controllers;

use App\Models\Karya;
use App\Models\Kategori;
use App\Models\User;
use App\Support\FrontendData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class KaryaController extends Controller
{
    public function index()
    {
        $arts = Karya::with(['user', 'kategori'])
            ->latest()
            ->get();

        $categories = Kategori::all();

        $artists = User::approved()
            ->withCount('karyas')
            ->get();

        return view('arts', [
            'categories' => $categories,
            'artsData' => FrontendData::arts($arts),
            'artistDirectory' => FrontendData::artistDirectory($artists),
        ]);
    }

    public function create()
    {
        $categories = Kategori::all();

        return view('form.art', compact('categories'));
    }

    /**
     * Menyimpan karya baru ke public/storage/karya.
     */
    public function store(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'file_gambar' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
            'id_kategori' => 'required|exists:kategoris,id_kategori',
        ]);

        $directory = public_path('storage/karya');

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $file = $request->file('file_gambar');

        $filename = Str::uuid() . '.' .
            strtolower($file->getClientOriginalExtension());

        $file->move($directory, $filename);

        $path = 'karya/' . $filename;

        Karya::create([
            'judul' => $request->judul,
            'deskripsi' => $request->deskripsi,
            'file_gambar' => $path,
            'id_user' => Auth::user()->id_user,
            'id_kategori' => $request->id_kategori,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Artwork berhasil diupload.',
                'redirect' => route('user.profile'),
            ]);
        }

        return redirect()
            ->route('user.profile')
            ->with('success', 'Artwork berhasil diupload.');
    }

    public function show($id)
    {
        $art = Karya::with(['user', 'kategori'])
            ->findOrFail($id);

        return view('art.detail', [
            'art' => FrontendData::art($art),
        ]);
    }

    public function edit($id)
    {
        $art = Karya::with('kategori')->findOrFail($id);

        $categories = Kategori::all();

        return view('form.edit-art', [
            'art' => $art,
            'categories' => $categories,
            'artData' => [[
                'id' => $art->id_karya,
                'title' => $art->judul,
                'description' => $art->deskripsi,
                'image' => FrontendData::imageUrl($art->file_gambar),
                'category' => (string) $art->id_kategori,
            ]],
        ]);
    }

    /**
     * Memperbarui karya.
     */
    public function update(Request $request, $id)
    {
        $art = Karya::findOrFail($id);

        $request->validate([
            'judul' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'file_gambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'id_kategori' => 'required|exists:kategoris,id_kategori',
        ]);

        $data = [
            'judul' => $request->judul,
            'deskripsi' => $request->deskripsi,
            'id_kategori' => $request->id_kategori,
        ];

        if ($request->hasFile('file_gambar')) {
            $directory = public_path('storage/karya');

            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            $file = $request->file('file_gambar');

            $filename = Str::uuid() . '.' .
                strtolower($file->getClientOriginalExtension());

            $file->move($directory, $filename);

            // Simpan path baru.
            $data['file_gambar'] = 'karya/' . $filename;

            // Hapus foto lama setelah foto baru berhasil disimpan.
            $this->deleteArtworkFile($art->file_gambar);
        }

        $art->update($data);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Artwork berhasil diperbarui.',
                'redirect' => route('user.profile'),
            ]);
        }

        return redirect()
            ->route('user.profile')
            ->with('success', 'Artwork berhasil diperbarui.');
    }

    /**
     * Menghapus file karya dari public/storage.
     */
    private function deleteArtworkFile($path)
    {
        if (!$path) {
            return;
        }

        $filePath = public_path(
            'storage/' . ltrim($path, '/\\')
        );

        if (is_file($filePath)) {
            unlink($filePath);
        }
    }

    public function destroy(Request $request, $id)
    {
        $art = Karya::findOrFail($id);

        $this->deleteArtworkFile($art->file_gambar);

        $art->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Artwork berhasil dihapus.',
            ]);
        }

        return redirect()
            ->route('arts')
            ->with('success', 'Artwork berhasil dihapus.');
    }
}
