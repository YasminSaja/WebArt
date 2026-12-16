<?php

namespace App\Http\Controllers;

use App\Models\Karya;
use App\Models\Kategori;
use App\Models\User;
use App\Support\FrontendData;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class AdminController extends Controller
{
    /**
     * Dashboard admin.
     */
    public function index()
    {
        $pendingUsers = User::where('role', 'user')
            ->where('status', 'pending')
            ->latest()
            ->get();

        $approvedUsers = User::where('role', 'user')
            ->where('status', 'approved')
            ->latest()
            ->get();

        $rejectedUsers = User::where('role', 'user')
            ->where('status', 'rejected')
            ->latest()
            ->get();

        // Ambil semua karya langsung dari database.
        $arts = Karya::with(['user', 'kategori'])
            ->latest()
            ->get();

        $artists = User::approved()
            ->withCount('karyas')
            ->with('karyas')
            ->latest()
            ->get();

        return view('admin.index', [
            'pendingUsers' => $pendingUsers,
            'approvedUsers' => $approvedUsers,
            'rejectedUsers' => $rejectedUsers,
            'artsData' => FrontendData::arts($arts),
            'artistsData' => $this->artistData($artists),
            'usersData' => $this->userData(
                $pendingUsers
                    ->concat($approvedUsers)
                    ->concat($rejectedUsers)
            ),
            'categories' => Kategori::all(),
        ]);
    }

    /**
     * Mengambil foto profil dari kolom yang tersedia.
     */
    private function profilePhoto(User $artist): ?string
    {
        if (Schema::hasColumn('users', 'profile_photo')) {
            return $artist->getAttribute('profile_photo');
        }

        if (Schema::hasColumn('users', 'foto_profil')) {
            return $artist->getAttribute('foto_profil');
        }

        return null;
    }

    /**
     * Data artist untuk dashboard.
     */
    private function artistData($artists)
    {
        return $artists->map(fn (User $artist) => [
            'id' => $artist->id_user,
            'name' => $artist->name,
            'bio' => $artist->bio ?? 'No bio yet.',
            'photo' => FrontendData::imageUrl(
                $this->profilePhoto($artist)
            ),
            'artworks' => $artist->karyas_count,
            'date' => $artist->created_at?->toIso8601String() ?? '',
            'arts' => $artist->karyas->map(fn (Karya $art) => [
                'id' => $art->id_karya,
                'image' => FrontendData::imageUrl(
                    $art->file_gambar
                ),
            ])->values(),
        ])->values();
    }

    /**
     * Data user untuk daftar pending.
     */
    private function userData($users)
    {
        return $users->map(fn (User $user) => [
            'id' => $user->id_user,
            'nama' => $user->name,
            'email' => $user->email,
            'tanggal' => $user->created_at?->toIso8601String() ?? '',
            'status' => $user->status,
        ])->values();
    }

    /**
     * Menyetujui pendaftaran user.
     */
    public function approve(Request $request, $id)
    {
        $user = User::where('role', 'user')
            ->findOrFail($id);

        $user->update([
            'status' => 'approved',
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Akun berhasil disetujui.',
            ]);
        }

        return back()->with(
            'success',
            'Akun berhasil disetujui.'
        );
    }

    /**
     * Menolak pendaftaran user.
     */
    public function reject(Request $request, $id)
    {
        $user = User::where('role', 'user')
            ->findOrFail($id);

        $user->update([
            'status' => 'rejected',
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Akun berhasil ditolak.',
            ]);
        }

        return back()->with(
            'success',
            'Akun berhasil ditolak.'
        );
    }

    /**
     * Menghapus file karya dari public/storage.
     */
    private function deleteArtworkFile(?string $path): void
    {
        if (!$path) {
            return;
        }

        // Cegah path keluar dari folder storage.
        $path = ltrim(str_replace('\\', '/', $path), '/');

        if (str_contains($path, '..')) {
            return;
        }

        $filePath = public_path('storage/' . $path);

        if (is_file($filePath)) {
            unlink($filePath);
        }
    }

    /**
     * Menghapus file foto profil.
     */
    private function deleteProfilePhoto(?string $path): void
    {
        if (!$path) {
            return;
        }

        $path = ltrim(str_replace('\\', '/', $path), '/');

        if (str_contains($path, '..')) {
            return;
        }

        $filePath = public_path('storage/' . $path);

        if (is_file($filePath)) {
            unlink($filePath);
        }
    }

    /**
     * Menghapus akun artist beserta seluruh karyanya.
     */
    public function destroyUser(Request $request, $id)
    {
        $user = User::where('role', 'user')
            ->findOrFail($id);

        foreach ($user->karyas as $art) {
            $this->deleteArtworkFile($art->file_gambar);
            $art->delete();
        }

        $photo = $this->profilePhoto($user);

        $this->deleteProfilePhoto($photo);

        $user->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Akun dan seluruh karya berhasil dihapus.',
            ]);
        }

        return back()->with(
            'success',
            'Akun berhasil dihapus.'
        );
    }
}
