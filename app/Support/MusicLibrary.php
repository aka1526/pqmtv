<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * The music library = every audio file in public/uploads/music.
 * Songs can be uploaded from the web pages or simply copied into that folder.
 */
class MusicLibrary
{
    public const DIR = 'uploads/music';

    public const EXTENSIONS = ['mp3', 'm4a', 'aac', 'ogg', 'oga', 'wav'];

    /** @return array<int, array{path: string, name: string, url: string, size: int}> sorted by name */
    public static function all(): array
    {
        $dir = public_path(self::DIR);
        $songs = [];
        foreach (is_dir($dir) ? scandir($dir) : [] as $file) {
            $full = $dir.DIRECTORY_SEPARATOR.$file;
            if (! is_file($full) || ! in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), self::EXTENSIONS, true)) {
                continue;
            }
            $path = self::DIR.'/'.$file;
            $songs[] = ['path' => $path, 'name' => self::name($path), 'url' => self::url($path), 'size' => filesize($full)];
        }
        usort($songs, fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));

        return $songs;
    }

    public static function has(?string $path): bool
    {
        return $path !== null && in_array($path, array_column(self::all(), 'path'), true);
    }

    /** "uploads/music/Keys Of Moon - The Epic Hero.mp3" → "Keys Of Moon - The Epic Hero" */
    public static function name(string $path): string
    {
        return pathinfo($path, PATHINFO_FILENAME);
    }

    /** Relative URL with each path segment encoded (file names may contain spaces or Thai). */
    public static function url(string $path): string
    {
        return '/'.implode('/', array_map('rawurlencode', explode('/', $path)));
    }

    /** Saves an upload under its own (cleaned) file name so it is easy to recognise in the list. */
    public static function store(UploadedFile $file): string
    {
        $dir = public_path(self::DIR);
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $ext = strtolower($file->getClientOriginalExtension() ?: 'mp3');
        $base = trim(preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]+/u', ' ', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)), ' .');
        $base = mb_substr($base !== '' ? $base : 'song', 0, 120);

        $name = $base.'.'.$ext;
        for ($i = 2; is_file($dir.DIRECTORY_SEPARATOR.$name); $i++) {
            $name = "{$base} ({$i}).{$ext}";
        }
        $file->move($dir, $name);

        return self::DIR.'/'.$name;
    }

    public static function delete(string $path): void
    {
        if (self::has($path)) {
            @unlink(public_path($path));
        }
    }
}
