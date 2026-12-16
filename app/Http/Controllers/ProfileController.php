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

    private function profilePhotoColumn(): ?string
    {
        if (Schema::hasColumn('users', 'foto_profil')) {
            return 'foto_profil';
        }

        if (Schema::hasColumn('users', 'profile_photo')) {
            return 'profile_photo';
        }

        return null;
    }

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

            if ($column) {
                $oldPhoto = $user->getAttribute($column);
                $directory = public_path('storage/profile_photos');

                if (!is_dir($directory)) {
                    mkdir($directory, 0755, true);
                }

                $file = $request->file('profile_photo');
                $filename = Str::uuid() . '.' .
                    strtolower($file->getClientOriginalExtension());

                $file->move($directory, $filename);

                $user->setAttribute(
                    $column,
                    'profile_photos/' . $filename
                );

                if ($oldPhoto) {
                    $cleanOld = preg_replace('#^/?storage/#', '', ltrim($oldPhoto, '/\\'));
                    $oldPath = public_path('storage/' . $cleanOld);

                    if (is_file($oldPath)) {
                        @unlink($oldPath);
                    }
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

        return redirect()->route('user.profile')
            ->with('success', 'Profile berhasil diperbarui.');
    }

    public function reset(Request $request)
    {
        $user = Auth::user();

        // 1. Hapus foto profil jika ada
        $column = $this->profilePhotoColumn();
        if ($column) {
            $oldPhoto = $user->getAttribute($column);

            if ($oldPhoto) {
                $cleanPhoto = preg_replace('#^/?storage/#', '', ltrim($oldPhoto, '/\\'));
                $oldPath = public_path('storage/' . $cleanPhoto);

                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }

            $user->setAttribute($column, null);
        }

        // 2. Kosongkan bio
        if (Schema::hasColumn('users', 'bio')) {
            $user->bio = null;
        }

        $user->save();

        // 3. Hapus semua karya milik user langsung via id_user
        $userId = $user->id_user ?? $user->id;
        $karyas = Karya::where('id_user', $userId)->get();

        foreach ($karyas as $karya) {
            if (!empty($karya->file_gambar)) {
                $cleanArt = preg_replace('#^/?storage/#', '', ltrim($karya->file_gambar, '/\\'));
                $artPath = public_path('storage/' . $cleanArt);

                if (is_file($artPath)) {
                    @unlink($artPath);
                }
            }
            $karya->delete();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Profile dan semua karya berhasil direset.',
            ]);
        }

        return redirect()->route('user.profile')
            ->with('success', 'Profile dan semua karya berhasil direset.');
    }
}