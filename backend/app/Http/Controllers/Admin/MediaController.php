<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class MediaController extends Controller
{
    public function __construct(protected MediaService $mediaService)
    {
    }

    public function upload(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
        ]);

        if ($validator->fails()) {
            Log::warning('Image upload validation failed', ['errors' => $validator->errors()->toArray()]);

            return response()->json([
                'success' => 0,
                'message' => $validator->errors()->first('image'),
            ], 422);
        }

        try {
            $url = $this->mediaService->upload($request->file('image'));

            return response()->json(['success' => 1, 'file' => ['url' => $url]]);
        } catch (\Throwable $e) {
            Log::error('Image upload failed', ['error' => $e->getMessage()]);

            return response()->json(['success' => 0, 'message' => 'Upload failed on the server.'], 500);
        }
    }
}
