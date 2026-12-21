<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * Admin > Media Library (21 Dec 2026). Upload images straight into the database and copy a
 * permanent link (/media/{id}/{name}) to use anywhere on the site. Needs manage_media.
 */
class MediaController extends Controller
{
    public const MAX_KB = 2048; // PHP's upload_max_filesize is 2M on local and staging

    private const TYPES = [
        IMAGETYPE_JPEG => ['image/jpeg', 'jpg'],
        IMAGETYPE_PNG => ['image/png', 'png'],
        IMAGETYPE_GIF => ['image/gif', 'gif'],
        IMAGETYPE_WEBP => ['image/webp', 'webp'],
    ];

    private const DEFAULT_FOLDERS = ['content', 'home', 'properties', 'team', 'blog', 'partners'];

    private const SCAN_EXT = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp', 'svg' => 'image/svg+xml'];

    private const COLS = ['id', 'folder', 'filename', 'original_name', 'mime', 'size', 'width', 'height', 'source', 'path', 'created_at'];

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $folder = (string) $request->query('folder', '');
        $limit = min(max((int) $request->query('limit', 60), 60), 1200);

        $query = DB::table('media_files')
            ->when($folder !== '', fn ($w) => $w->where('folder', $folder))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('filename', 'ilike', '%'.addcslashes($q, '%_\\').'%')
                ->orWhere('original_name', 'ilike', '%'.addcslashes($q, '%_\\').'%')));

        $matching = (clone $query)->count();
        $files = $query->orderByDesc('created_at')->orderBy('filename')->limit($limit)->get(self::COLS)->map(fn ($f) => $this->present($f));

        $counts = DB::table('media_files')->selectRaw('folder, count(*) as n')->groupBy('folder')->orderBy('folder')->pluck('n', 'folder');
        $folders = collect(self::DEFAULT_FOLDERS)->merge($counts->keys())->unique()->sort()->values()
            ->map(fn ($f) => ['name' => $f, 'count' => (int) ($counts[$f] ?? 0)]);

        return Inertia::render('Admin/Media', [
            'files' => $files,
            'folders' => $folders,
            'filters' => ['q' => $q, 'folder' => $folder, 'limit' => $limit],
            'matching' => $matching,
            'total' => (int) DB::table('media_files')->count(),
            'storedBytes' => (int) DB::table('media_files')->where('source', 'upload')->sum('size'),
            'maxKb' => self::MAX_KB,
            'siteUrl' => rtrim(config('app.url'), '/'),
        ]);
    }

    /** One image per request (the page uploads a batch one by one). Returns JSON. */
    public function upload(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:'.self::MAX_KB, 'mimes:jpg,jpeg,png,gif,webp'],
            'folder' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9][a-z0-9-]*(\/[a-z0-9][a-z0-9-]*)?$/'],
        ], [
            'file.max' => 'Images can be at most '.(self::MAX_KB / 1024).' MB.',
            'file.mimes' => 'Only PNG, JPG, GIF or WebP images can be uploaded.',
            'folder.regex' => 'Folder names can use lowercase letters, numbers and dashes (one "/" allowed).',
        ]);

        $file = $request->file('file');
        $bytes = file_get_contents($file->getRealPath());
        $info = @getimagesizefromstring($bytes);
        if (!$info || !isset(self::TYPES[$info[2]])) {
            return response()->json(['message' => 'That file is not a valid PNG, JPG, GIF or WebP image.'], 422);
        }
        [$mime, $ext] = self::TYPES[$info[2]];
        $folder = $request->input('folder');
        $hash = hash('sha256', $bytes);

        $existing = DB::table('media_files')->where('sha256', $hash)->where('folder', $folder)->first(self::COLS);
        if ($existing) {
            return response()->json(['file' => $this->present($existing), 'duplicate' => true]);
        }

        $base = Str::limit(Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)), 80, '') ?: 'image';
        $id = Str::uuid()->toString();
        $thumb = $this->thumbnail($bytes);

        DB::table('media_files')->insert([
            'id' => $id,
            'folder' => $folder,
            'filename' => "{$base}.{$ext}",
            'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'mime' => $mime,
            'size' => strlen($bytes),
            'width' => $info[0] ?: null,
            'height' => $info[1] ?: null,
            'sha256' => $hash,
            'source' => 'upload',
            // base64 only contains [A-Za-z0-9+/=], so inlining it is safe; pgsql PDO can't bind raw bytea strings.
            'data' => DB::raw("decode('".base64_encode($bytes)."', 'base64')"),
            'thumb' => $thumb === null ? null : DB::raw("decode('".base64_encode($thumb)."', 'base64')"),
            'uploaded_by' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AdminAccess::log($request->user()->id, 'media.upload', 'media', $id, ['file' => "{$folder}/{$base}.{$ext}", 'bytes' => strlen($bytes)], $request);

        return response()->json(['file' => $this->present(DB::table('media_files')->where('id', $id)->first(self::COLS))]);
    }

    /** Rename the link name and/or move to another folder. The id (and so old links) never changes. */
    public function update(Request $request, string $id)
    {
        $f = DB::table('media_files')->where('id', $id)->first();
        abort_unless($f, 404);
        $data = $request->validate([
            'filename' => ['required', 'string', 'max:120'],
            'folder' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9][a-z0-9-]*(\/[a-z0-9][a-z0-9-]*)?$/'],
        ]);

        $changes = ['folder' => $data['folder'], 'updated_at' => now()];
        if ($f->source === 'upload') {
            $ext = pathinfo($f->filename, PATHINFO_EXTENSION);
            $base = Str::limit(Str::slug(preg_replace('/\.[a-z0-9]{2,4}$/i', '', $data['filename'])), 80, '') ?: 'image';
            $changes['filename'] = "{$base}.{$ext}";
        }
        DB::table('media_files')->where('id', $id)->update($changes);
        AdminAccess::log($request->user()->id, 'media.update', 'media', $id, ['from' => "{$f->folder}/{$f->filename}", 'to' => $changes['folder'].'/'.($changes['filename'] ?? $f->filename)], $request);

        return back()->with('status', 'Image updated.');
    }

    public function destroy(Request $request, string $id)
    {
        $f = DB::table('media_files')->where('id', $id)->first(['id', 'folder', 'filename', 'source']);
        abort_unless($f, 404);
        DB::table('media_files')->where('id', $id)->delete();
        AdminAccess::log($request->user()->id, 'media.delete', 'media', $id, ['file' => "{$f->folder}/{$f->filename}", 'source' => $f->source], $request);

        return back()->with('status', $f->source === 'file'
            ? 'Removed from the library (the file itself is still on the server).'
            : 'Image deleted. Any page still using its link will show a broken image.');
    }

    /** Register images that already exist as files so they can be found and linked from here. */
    public function scan(Request $request)
    {
        $roots = [
            public_path('images') => '/images',
            storage_path('app/public') => '/storage',
        ];
        $known = DB::table('media_files')->whereNotNull('path')->pluck('path')->flip();
        $rows = [];
        $found = 0;

        foreach ($roots as $dir => $urlBase) {
            if (!is_dir($dir)) continue;
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if ($found >= 5000) break 2;
                $ext = strtolower($file->getExtension());
                if (!$file->isFile() || !isset(self::SCAN_EXT[$ext])) continue;
                $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($dir)));
                $path = $urlBase.$rel;
                $found++;
                if (isset($known[$path]) || strlen($path) > 500) continue;

                $dims = $ext === 'svg' ? false : @getimagesize($file->getPathname());
                $segments = array_slice(explode('/', trim($urlBase.dirname($rel), '/')), 0, 2);
                $folder = Str::limit(implode('/', array_map(fn ($s) => Str::slug($s) ?: 'files', $segments)), 60, '');
                $rows[] = [
                    'id' => Str::uuid()->toString(),
                    'folder' => $folder,
                    'filename' => Str::limit($file->getFilename(), 160, ''),
                    'original_name' => $file->getFilename(),
                    'mime' => self::SCAN_EXT[$ext],
                    'size' => (int) $file->getSize(),
                    'width' => $dims ? $dims[0] : null,
                    'height' => $dims ? $dims[1] : null,
                    'source' => 'file',
                    'path' => $path,
                    'uploaded_by' => $request->user()->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                $known[$path] = true;
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('media_files')->insertOrIgnore($chunk);
        }
        AdminAccess::log($request->user()->id, 'media.scan', 'media', null, ['found' => $found, 'added' => count($rows)], $request);

        return back()->with('status', count($rows)
            ? 'Found '.count($rows).' new image'.(count($rows) === 1 ? '' : 's').' on the server and added them to the library.'
            : "No new images found ({$found} already in the library).");
    }

    private function present(object $f): array
    {
        $url = $f->source === 'file' ? $f->path : "/media/{$f->id}/{$f->filename}";

        return [
            'id' => $f->id,
            'folder' => $f->folder,
            'filename' => $f->filename,
            'original_name' => $f->original_name,
            'mime' => $f->mime,
            'size' => (int) $f->size,
            'width' => $f->width ? (int) $f->width : null,
            'height' => $f->height ? (int) $f->height : null,
            'source' => $f->source,
            'url' => $url,
            'thumb' => $f->source === 'file' ? $f->path : "/media/{$f->id}/thumb",
            'created_at' => (string) $f->created_at,
        ];
    }

    /** ~480px JPEG preview for the grid; null if GD is missing or the image can't be read. */
    private function thumbnail(string $bytes): ?string
    {
        if (!function_exists('imagecreatefromstring')) return null;
        $src = @imagecreatefromstring($bytes);
        if (!$src) return null;
        $w = imagesx($src); $h = imagesy($src);
        $scale = min(1, 480 / max($w, $h));
        $tw = max(1, (int) round($w * $scale)); $th = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($tw, $th);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // transparent areas -> white
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $tw, $th, $w, $h);
        ob_start();
        imagejpeg($dst, null, 78);
        $out = ob_get_clean();
        imagedestroy($src); imagedestroy($dst);

        return $out ?: null;
    }
}
