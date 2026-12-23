<?php

declare(strict_types=1);

namespace AGC\Infrastructure\Media;

use Awcodes\Curator\Facades\Glide;
use Awcodes\Curator\Models\Media;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Lightweight WebP versions of media library images. The original is used when
 * it cannot be resized safely: vectors, animations, private or missing files, a
 * missing signing token, or dimensions that would exhaust the 256 MB PHP limit.
 */
final class ResizedImage
{
    private const RESIZABLE = ['jpg', 'jpeg', 'png', 'webp', 'avif'];

    // Measured with GD. Rotating a photo needs a second full-size copy, and
    // formats with transparency take more memory than JPEG.
    private const MAX_JPEG_PIXELS = 32_000_000;

    private const MAX_ROTATED_JPEG_PIXELS = 12_500_000;

    private const MAX_OTHER_PIXELS = 20_000_000;

    public static function url(?Media $media, int $width): ?string
    {
        if ($media === null || ! self::isResizable($media)) {
            return $media?->url;
        }

        return url(Glide::getMediaUrl($media, ['w' => $width, 'fit' => 'max', 'fm' => 'webp', 'q' => 78]));
    }

    /**
     * @param  list<int>  $widths
     */
    public static function srcset(?Media $media, array $widths): ?string
    {
        if ($media === null || ! self::isResizable($media)) {
            return null;
        }

        return implode(', ', array_map(static fn (int $width): string => self::url($media, $width).' '.$width.'w', $widths));
    }

    private static function isResizable(Media $media): bool
    {
        return in_array(strtolower((string) $media->ext), self::RESIZABLE, true)
            && $media->isPublic()
            && filled(config('curator.glide_token'))
            && self::fitsInMemory($media);
    }

    private static function fitsInMemory(Media $media): bool
    {
        $disk = Storage::disk($media->disk);

        return rescue(static function () use ($disk, $media): bool {
            if (! $disk->exists($media->path)) {
                return false;
            }

            $key = 'resizable-image:'.md5($media->disk.'|'.$media->path.'|'.$disk->lastModified($media->path));

            return (bool) Cache::rememberForever($key, static function () use ($disk, $media): int {
                $contents = (string) $disk->get($media->path);
                $size = @getimagesizefromstring($contents);

                if ($size === false) {
                    return 0;
                }

                $limit = self::MAX_OTHER_PIXELS;

                if ($size[2] === IMAGETYPE_JPEG) {
                    $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($contents));
                    $limit = (int) ($exif['Orientation'] ?? 1) > 1 ? self::MAX_ROTATED_JPEG_PIXELS : self::MAX_JPEG_PIXELS;
                }

                return $limit >= $size[0] * $size[1] ? 1 : 0;
            });
        }, false);
    }
}
