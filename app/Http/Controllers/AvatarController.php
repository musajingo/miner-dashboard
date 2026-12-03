<?php

namespace App\Http\Controllers;

use App\Actions\Profile\StoreAvatar;
use App\Http\Requests\UpdateAvatarRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AvatarController extends Controller
{
    public function update(UpdateAvatarRequest $request, StoreAvatar $storeAvatar): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $storeAvatar->handle($user, $request->file('avatar'));

        return redirect()->route('profile.edit')->with('status', 'avatar-updated');
    }

    /**
     * Serve the user's own picture. The Content-Type comes from our own type list,
     * and the headers stop browsers from treating it as anything but an image.
     */
    public function show(Request $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $path = $user->avatar_path;

        abort_if($path === null || ! Storage::disk(StoreAvatar::DISK)->exists($path), 404);

        $mime = collect(StoreAvatar::TYPES)->firstWhere('extension', pathinfo($path, PATHINFO_EXTENSION))['mime'] ?? null;

        abort_if($mime === null, 404);

        return Storage::disk(StoreAvatar::DISK)->response($path, headers: [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
