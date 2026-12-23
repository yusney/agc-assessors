<?php

declare(strict_types=1);

namespace AGC\Infrastructure\Media;

use Awcodes\Curator\Facades\Glide;
use Awcodes\Curator\Models\Media;

/**
 * Lightweight WebP versions of media library images. The original is used when
 * it cannot be resized safely: vectors, animations, private files or a missing
 * signing token.
 */
final class ResizedImage
{
    private const RESIZABLE = ['jpg', 'jpeg', 'png', 'webp', 'avif'];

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
            && filled(config('curator.glide_token'));
    }
}
