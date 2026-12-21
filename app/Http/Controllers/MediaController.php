<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Serves Media Library images stored in the database (21 Dec 2026). A file's bytes never
 * change for a given id, so responses are cached for a year. Files registered from disk
 * ("Scan existing images") redirect to their real public path.
 */
class MediaController extends Controller
{
    public function show(Request $request, string $id)
    {
        return $this->send($request, $id, 'data');
    }

    public function thumb(Request $request, string $id)
    {
        return $this->send($request, $id, 'thumb');
    }

    private function send(Request $request, string $id, string $column)
    {
        $f = DB::table('media_files')->where('id', $id)->first(['id', 'mime', 'path', 'source', 'filename', 'updated_at']);
        abort_unless($f, 404);

        if ($f->source === 'file') {
            return redirect($f->path, 301);
        }

        $etag = '"'.md5($f->id.$column.$f->updated_at).'"';
        $headers = [
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'ETag' => $etag,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'",
        ];
        if (trim((string) $request->header('If-None-Match')) === $etag) {
            return response('', 304, $headers);
        }

        $b64 = DB::table('media_files')->where('id', $id)->selectRaw("encode({$column}, 'base64') as b")->value('b');
        if ($b64 === null && $column === 'thumb') {
            $b64 = DB::table('media_files')->where('id', $id)->selectRaw("encode(data, 'base64') as b")->value('b');
            $column = 'data';
        }
        abort_if($b64 === null, 404);

        $bytes = base64_decode(str_replace(["\n", "\r"], '', $b64));

        return response($bytes, 200, $headers + [
            'Content-Type' => $column === 'thumb' ? 'image/jpeg' : $f->mime,
            'Content-Length' => strlen($bytes),
            'Content-Disposition' => 'inline; filename="'.$f->filename.'"',
        ]);
    }
}
