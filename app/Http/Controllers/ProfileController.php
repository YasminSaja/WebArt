<?php

namespace App\Http\Controllers;

use App\Models\Karya;
use App\Models\Kategori;
use App\Models\User;
use App\Support\FrontendData;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    public function show()
    {
        $user = Auth::user();

        return view('user.profile', [
            'user' => FrontendData::profileUser($user),
            'arts' => FrontendData::arts($this->ownArts()),
            'categories' => Kategori::all(),
        ]);
    }

    public function home()
    {
        $arts = $this->allArts();

        $artists = User::approved()
            ->withCount('karyas')
            ->orderByDesc('karyas_count')
            ->get();

        return view('user.home', [
            'arts' => $arts,
            'artsData' => FrontendData::arts($arts),
            'newestArts' => $arts->take(4),
            'artists' => $artists,
        ]);
    }

    public function arts()
    {
        return view('user.arts', [
            'arts' => FrontendData::arts($this->allArts()),
            'artistDirectory' => FrontendData::artistDirectory(
                $this->artists()
            ),
        ]);
    }

    public function artist()
    {
        return view('user.artist', [
            'artists' => FrontendData::artists($this->artists()),
            'name' => Auth::user()->name,
        ]);
    }

    public function category()
    {
        $categories = Kategori::all();

        return view('user.category', [
            'arts' => FrontendData::arts($this->allArts()),
            'categories' => $categories,
            'categoryList' => FrontendData::categories($categories),
        ]);
    }

    private function allArts(): Collection
    {
        return Karya::with('user', 'kategori')
            ->latest()
            ->get();
    }

    private function ownArts()
    {
        return Auth::user()
            ->karyas()
            ->with('user', 'kategori')
            ->latest()
            ->get();
    }

    public function editForm()
    {
        return view('form.profile', [
            'user' => FrontendData::profileUser(Auth::user()),
        ]);
    }

    private function artists()
    {
        return User::approved()
            ->withCount('karyas')
            ->get();
    }

    /**
     * Menentukan kolom foto profil yang tersedia di database.
     */
    private function profilePhotoColumn(): string
    {
        if (Schema::hasColumn('users', 'profile_photo')) {
            return 'profile_photo';
        }

        if (Schema::hasColumn('users', 'foto_profil')) {
            return 'foto_profil';
        }

        throw new \RuntimeException(
            'Kolom foto profil tidak ditemukan pada tabel users.'
        );
    }

    /**
     * Memperbarui profil dan menyimpan foto ke public/storage/pp.
     */
    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name' => 'required|string|max:255',
            'bio' => 'nullable|string|max:1000',
            'profile_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $user->name = $request->name;
        $user->bio = $request->bio;

        if ($request->hasFile('profile_photo')) {

            $column = $this->profilePhotoColumn();

            $oldPhoto = $user->getAttribute($column);

            $directory = public_path('storage/profile_photos');

            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            $file = $request->file('profile_photo');

            $filename = Str::uuid() . '.' .
                strtolower($file->getClientOriginalExtension());

            $file->move($directory, $filename);

            // Simpan path foto baru ke database.
            $user->setAttribute(
                $column,
                'profile_photos/' . $filename
            );

            // Hapus foto lama setelah upload berhasil.
            if ($oldPhoto) {
                $oldPath = public_path(
                    'storage/' . ltrim($oldPhoto, '/\\')
                );

                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }
        }

        $user->save();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Profile berhasil diperbarui.',
            ]);
        }

        return back()->with(
            'success',
            'Profile berhasil diperbarui.'
        );
    }
}
