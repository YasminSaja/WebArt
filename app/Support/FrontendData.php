<?php

namespace App\Support;

use App\Models\Karya;
use App\Models\Kategori;
use App\Models\User;

class FrontendData
{
    public static function imageUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        // Bersihkan awalan /storage/ jika sudah ada di database agar tidak dobel
        $cleanPath = preg_replace('#^/?storage/#', '', ltrim($path, '/'));

        return url('storage/' . $cleanPath);
    }

    private static function storageUrl(?string $path): ?string
    {
        return self::imageUrl($path);
    }

    public static function art(Karya $art): array
    {
        return [
            'id' => $art->id_karya,
            'title' => $art->judul ?? 'Untitled',
            'description' => $art->deskripsi ?: 'No description.',
            'image' => self::storageUrl($art->file_gambar) ?? '',
            'artistId' => $art->id_user,
            'artist' => $art->user?->name ?? 'Unknown Artist',
            'artistPhoto' => self::storageUrl($art->user?->foto_profil),
            'category' => $art->kategori?->nama_kategori ?? 'Uncategorized',
            'date' => $art->created_at?->toIso8601String() ?? '',
        ];
    }

    public static function arts(iterable $arts): array
    {
        $result = [];

        foreach ($arts as $art) {
            $result[] = self::art($art);
        }

        return $result;
    }

    public static function artist(User $artist): array
    {
        $artworks = $artist->karyas_count
            ?? $artist->karyas()->count();

        return [
            'id' => $artist->id_user,
            'name' => $artist->name ?? 'Artist',
            'bio' => $artist->bio ?: 'CreateTopia artist.',
            'photo' => self::storageUrl($artist->foto_profil),
            'artworks' => $artworks,
            'date' => $artist->created_at?->toIso8601String() ?? '',
        ];
    }

    public static function artists(iterable $artists): array
    {
        $result = [];

        foreach ($artists as $artist) {
            $result[] = self::artist($artist);
        }

        return $result;
    }

    public static function artistDirectory(iterable $artists): array
    {
        $directory = [];

        foreach ($artists as $artist) {
            $directory[$artist->id_user] = [
                'name' => $artist->name ?? 'Artist',
                'bio' => $artist->bio ?: '',
                'image' => self::storageUrl($artist->foto_profil) ?? '',
            ];
        }

        return $directory;
    }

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

    public static function profileUser(User $user): array
    {
        return [
            'name' => $user->name ?? 'Your Name',
            'bio' => $user->bio ?: 'Your bio goes here.',
            'photo' => self::storageUrl($user->foto_profil),
        ];
    }
}