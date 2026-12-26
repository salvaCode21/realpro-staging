<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SellerPropertyController;
use App\Services\AdminAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * 26 Dec 2026 -- admin media manager on the listing review page (CLAUDE.md: "admin may send
 * their own team to shoot an exclusive photo"). Same storage, limits and allowed types as the
 * seller's Stage 3 upload, and the same "replace the whole ordered list" save Stage 3 does.
 * The first photo in order is the cover everywhere -- no new column.
 */
class PropertyMediaController extends Controller
{
    public const TYPES = ['photo', 'video', 'virtual_tour', 'map', 'floor_plan', 'building_plan', 'layout_plan'];

    public function upload(Request $request, string $id)
    {
        abort_unless(DB::table('properties')->where('id', $id)->exists(), 404);
        $request->validate([
            'file' => 'required|file',
            'kind' => 'required|in:image,video',
            'subdir' => 'required|in:media',
        ], ['file.required' => 'The file did not reach the server. It may be larger than the server allows.']);

        $url = SellerPropertyController::storeUploadedFile($request->file('file'), 'media', $request->kind, $id);
        return response()->json(['url' => $url]);
    }

    public function save(Request $request, string $id)
    {
        abort_unless(DB::table('properties')->where('id', $id)->exists(), 404);
        $data = $request->validate([
            'media' => 'present|array|max:200',
            'media.*.media_type' => 'required|in:' . implode(',', self::TYPES),
            'media.*.url' => 'required|string|max:255',
        ]);
        foreach ($data['media'] as $m) {
            if (!preg_match('#^https?://#i', $m['url']) && !str_starts_with($m['url'], '/')) {
                return response()->json(['message' => 'One of the items has an invalid link.'], 422);
            }
        }

        $before = DB::table('property_media')->where('property_id', $id)->count();
        DB::transaction(function () use ($id, $data) {
            DB::table('property_media')->where('property_id', $id)->delete();
            foreach (array_values($data['media']) as $i => $m) {
                DB::table('property_media')->insert([
                    'id' => Str::uuid()->toString(), 'property_id' => $id,
                    'media_type' => $m['media_type'], 'url' => $m['url'], 'sequence' => $i + 1,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
        AdminAccess::log($request->user()->id, 'property.media.update', 'property', $id, ['before' => $before, 'after' => count($data['media'])], $request);

        return response()->json([
            'ok' => true,
            'message' => 'Photos and videos saved.',
            'media' => DB::table('property_media')->where('property_id', $id)->orderBy('sequence')->get(['id', 'media_type', 'url', 'sequence']),
        ]);
    }
}
