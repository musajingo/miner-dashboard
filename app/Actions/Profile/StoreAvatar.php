<?php

namespace App\Actions\Profile;

use App\Models\User;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Store a profile picture so that nothing in the upload can ever run:
 *
 * 1. The real type is read from the file's content, not its name.
 * 2. The image is decoded and redrawn as a brand new file. Only pixels survive,
 *    so hidden PHP, scripts and EXIF/GPS data are dropped.
 * 3. The name is random and the extension is ours, never the uploader's.
 * 4. It is saved on the private disk (storage/app/private), outside public/,
 *    and only ever served through AvatarController with an image Content-Type.
 */
class StoreAvatar
{
    public const DISK = 'local';

    public const MAX_SIZE = 512;

    /**
     * Allowed image types and the extension and Content-Type we give them.
     *
     * @var array<int, array{extension: string, mime: string}>
     */
    public const TYPES = [
        IMAGETYPE_JPEG => ['extension' => 'jpg', 'mime' => 'image/jpeg'],
        IMAGETYPE_PNG => ['extension' => 'png', 'mime' => 'image/png'],
        IMAGETYPE_WEBP => ['extension' => 'webp', 'mime' => 'image/webp'],
    ];

    /**
     * The Content-Type for a stored avatar, found by its extension. Null if it's not one of ours.
     */
    public static function mimeFor(string $path): ?string
    {
        $extension = pathinfo($path, PATHINFO_EXTENSION);

        foreach (self::TYPES as $type) {
            if ($type['extension'] === $extension) {
                return $type['mime'];
            }
        }

        return null;
    }

    /**
     * @return string The stored path, e.g. avatars/0193....jpg
     */
    public function handle(User $user, UploadedFile $file): string
    {
        $contents = (string) file_get_contents($file->getRealPath());

        $type = getimagesizefromstring($contents)[2] ?? null;
        $image = isset(self::TYPES[$type]) ? @imagecreatefromstring($contents) : false;

        if ($image === false) {
            throw ValidationException::withMessages([
                'avatar' => __('The picture must be a JPEG, PNG or WebP image.'),
            ]);
        }

        $path = 'avatars/'.Str::uuid7().'.'.self::TYPES[$type]['extension'];

        Storage::disk(self::DISK)->put($path, $this->redraw($image, $type));

        $oldPath = $user->avatar_path;
        $user->forceFill(['avatar_path' => $path])->save();

        if ($oldPath !== null) {
            Storage::disk(self::DISK)->delete($oldPath);
        }

        return $path;
    }

    /**
     * Shrink to fit MAX_SIZE and encode a fresh image from the pixels only.
     */
    private function redraw(GdImage $image, int $type): string
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, self::MAX_SIZE / max($width, $height));

        $canvas = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, imagesx($canvas), imagesy($canvas), $width, $height);

        ob_start();

        match ($type) {
            IMAGETYPE_JPEG => imagejpeg($canvas, null, 85),
            IMAGETYPE_PNG => imagepng($canvas),
            IMAGETYPE_WEBP => imagewebp($canvas, null, 85),
            default => throw new LogicException('Unsupported image type.'),
        };

        return (string) ob_get_clean();
    }
}
