<?php

namespace App\Support;

use App\Models\Karya;
use App\Models\Kategori;
use App\Models\User;

class FrontendData
{
    /**
     * Membuat URL gambar dari folder public/storage.
     */
    public static function imageUrl(?string $path): string
    {
        if (!$path) {
            return '';
        }

        // Jika sudah berupa URL lengkap, gunakan langsung.
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        $path = str_replace('\\', '/', $path);
        $path = ltrim($path, '/');

        // Mencegah storage/storage jika path lama
        // sudah menyertakan awalan storage/.
        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, 8);
        }

        return asset('storage/' . $path);
    }

    /**
     * Mengambil foto profil dari salah satu kolom database.
     */
    private static function profilePhoto(User $user): ?string
    {
        return $user->getAttribute('profile_photo')
            ?: $user->getAttribute('foto_profil')
            ?: null;
    }

    /**
     * Satu karya untuk JavaScript.
     */
    public static function art(Karya $art): array
    {
        return [
            'id' => $art->id_karya,

            'title' => $art->judul ?? 'Untitled',

            'description' => $art->deskripsi ?: 'No description.',

            'image' => self::imageUrl($art->file_gambar),

            'artistId' => $art->id_user,

            'artist' => $art->user?->name ?? 'Unknown Artist',

            'artistPhoto' => self::imageUrl(
                self::profilePhoto($art->user)
            ) ?: null,

            'category' => $art->kategori?->nama_kategori
                ?? 'Uncategorized',

            'date' => $art->created_at?->toIso8601String() ?? '',
        ];
    }

    /**
     * Daftar karya.
     */
    public static function arts(iterable $arts): array
    {
        $result = [];

        foreach ($arts as $art) {
            $result[] = self::art($art);
        }

        return $result;
    }

    /**
     * Satu artist untuk JavaScript.
     */
    public static function artist(User $artist): array
    {
        $artworks = $artist->karyas_count
            ?? $artist->karyas()->count();

        return [
            'id' => $artist->id_user,

            'name' => $artist->name ?? 'Artist',

            'bio' => $artist->bio ?: 'CreateTopia artist.',

            'photo' => self::imageUrl(
                self::profilePhoto($artist)
            ) ?: null,

            'artworks' => $artworks,

            'date' => $artist->created_at?->toIso8601String() ?? '',
        ];
    }

    /**
     * Daftar artist.
     */
    public static function artists(iterable $artists): array
    {
        $result = [];

        foreach ($artists as $artist) {
            $result[] = self::artist($artist);
        }

        return $result;
    }

    /**
     * Direktori artist berdasarkan ID.
     */
    public static function artistDirectory(iterable $artists): array
    {
        $directory = [];

        foreach ($artists as $artist) {
            $directory[$artist->id_user] = [
                'name' => $artist->name ?? 'Artist',

                'bio' => $artist->bio ?: '',

                'image' => self::imageUrl(
                    self::profilePhoto($artist)
                ),
            ];
        }

        return $directory;
    }

    /**
     * Daftar kategori.
     */
    public static function categories(iterable $categories): array
    {
        $result = [];

        foreach ($categories as $category) {
            $result[] = [
                'id_kategori' => $category->id_kategori,
                'nama_kategori' => $category->nama_kategori,
            ];
        }

        return $result;
    }

    /**
     * Data profil user yang sedang login.
     */
    public static function profileUser(User $user): array
    {
        return [
            'name' => $user->name ?? 'Your Name',

            'bio' => $user->bio ?: 'Your bio goes here.',

            'photo' => self::imageUrl(
                self::profilePhoto($user)
            ) ?: null,
        ];
    }
}
