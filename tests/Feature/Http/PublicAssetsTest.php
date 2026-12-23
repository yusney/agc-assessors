<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use AGC\Infrastructure\Media\ResizedImage;
use AGC\Infrastructure\Persistence\Eloquent\Models\EloquentOffice;
use AGC\Infrastructure\Persistence\Eloquent\Models\HomeSection;
use Awcodes\Curator\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class PublicAssetsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['curator.glide_token' => 'test-token']);
        Storage::fake('public');
    }

    private function media(string $ext = 'jpg', string $visibility = 'public'): Media
    {
        $path = "photo.{$ext}";
        Storage::disk('public')->put($path, $ext === 'jpg' ? UploadedFile::fake()->image($path, 2400, 1200)->getContent() : '<svg/>');

        return Media::create([
            'disk' => 'public', 'directory' => null, 'visibility' => $visibility, 'name' => 'photo', 'path' => $path,
            'width' => 2400, 'height' => 1200, 'size' => 1000, 'type' => $ext === 'jpg' ? 'image/jpeg' : 'image/svg+xml', 'ext' => $ext,
        ]);
    }

    public function test_pages_do_not_load_assets_from_third_parties(): void
    {
        EloquentOffice::create([
            'name' => ['ca' => 'Oficina'], 'address' => ['ca' => 'Carrer 1'], 'city' => ['ca' => 'Granollers'],
            'slug' => ['ca' => 'granollers'], 'lat' => 41.6, 'lng' => 2.28, 'is_active' => true,
        ]);
        HomeSection::create(['type' => 'offices_map', 'slug' => 'map', 'title' => ['ca' => 'Mapa'], 'sort_order' => 1, 'is_active' => true]);

        foreach (['/', '/oficines', '/oficines/granollers', '/contacte', '/admin/login'] as $page) {
            $html = (string) $this->get($page)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression('/googleapis|gstatic|unpkg|cdnjs|jsdelivr|bunny\.net/', $html, $page);
        }
    }

    public function test_resized_image_is_served_as_a_small_webp(): void
    {
        $response = $this->get((string) ResizedImage::url($this->media(), 800))->assertOk();

        $this->assertSame('image/webp', $response->headers->get('Content-Type'));
        $size = getimagesizefromstring($response->streamedContent());
        $this->assertSame([800, 400], [$size[0], $size[1]]);
    }

    public function test_original_is_used_when_it_cannot_be_resized(): void
    {
        $this->assertNull(ResizedImage::url(null, 800));

        $svg = $this->media('svg');
        $this->assertSame($svg->url, ResizedImage::url($svg, 800));
        $this->assertNull(ResizedImage::srcset($svg, [800]));

        config(['curator.glide_token' => null]);
        $jpg = $this->media();
        $this->assertSame($jpg->url, ResizedImage::url($jpg, 800));
    }

    /** @return iterable<string, array{string, bool}> */
    public static function dimensions(): iterable
    {
        yield 'large photo' => [self::jpegHeader(5439, 3631), true];
        yield 'photo over the limit' => [self::jpegHeader(8000, 6000), false];
        yield 'rotated 12 MP photo' => [self::jpegHeader(4032, 3024, 6), true];
        yield 'rotated 14 MP photo' => [self::jpegHeader(4300, 3240, 6), false];
        yield 'rotated 24 MP photo' => [self::jpegHeader(5712, 4284, 6), false];
        yield 'large PNG' => [self::pngHeader(6720, 4480), false];
        yield 'PNG' => [self::pngHeader(4000, 3000), true];
        yield 'not an image' => ['text', false];
    }

    #[DataProvider('dimensions')]
    public function test_images_that_would_exhaust_the_memory_keep_the_original(string $content, bool $resized): void
    {
        $media = $this->media();
        Storage::disk('public')->put($media->path, $content);

        $this->assertSame($resized, ResizedImage::url($media, 800) !== $media->url);
    }

    public function test_missing_file_keeps_the_original_url(): void
    {
        $media = $this->media();
        Storage::disk('public')->delete($media->path);

        $this->assertSame($media->url, ResizedImage::url($media, 800));
    }

    private static function jpegHeader(int $width, int $height, ?int $orientation = null): string
    {
        $exif = '';
        if ($orientation !== null) {
            $tiff = "II*\0".pack('V', 8).pack('v', 1).pack('vvVvv', 0x0112, 3, 1, $orientation, 0).pack('V', 0);
            $exif = "\xFF\xE1".pack('n', strlen($tiff) + 8)."Exif\0\0".$tiff;
        }

        return "\xFF\xD8".$exif."\xFF\xC0".pack('nCnnC', 17, 8, $height, $width, 3)."\x01\x11\0\x02\x11\0\x03\x11\0"
            ."\xFF\xDA".pack('n', 12)."\x03\x01\0\x02\0\x03\0\0\x3F\0\xFF\xD9";
    }

    private static function pngHeader(int $width, int $height): string
    {
        $header = 'IHDR'.pack('NN', $width, $height)."\x08\x06\0\0\0";

        return "\x89PNG\r\n\x1a\n".pack('N', 13).$header.pack('N', crc32($header));
    }

    public function test_first_hero_and_carousel_images_are_in_the_html_and_the_rest_are_lazy(): void
    {
        $id = $this->media()->id;
        HomeSection::create([
            'type' => 'hero', 'slug' => 'hero', 'title' => ['ca' => 'Hero'], 'sort_order' => 1, 'is_active' => true,
            'settings' => ['hero_slides' => [['media_id' => $id, 'image_alt' => 'Un'], ['image_url' => 'https://example.com/b.jpg', 'image_alt' => 'Dos']]],
        ]);
        HomeSection::create([
            'type' => 'carousel', 'slug' => 'carousel', 'title' => ['ca' => 'C'], 'sort_order' => 2, 'is_active' => true,
            'carousel_items' => [['media_id' => $id, 'title' => ['ca' => 'Primer']], ['image_url' => 'https://example.com/c.jpg', 'title' => ['ca' => 'Segon']]],
        ]);

        $html = (string) $this->get('/')->assertOk()->getContent();

        foreach (['Un' => 'fetchpriority="high"', 'Primer' => 'fetchpriority="high"', 'Dos' => 'loading="lazy"', 'Segon' => 'loading="lazy"'] as $alt => $attribute) {
            $this->assertSame(1, preg_match('/<img[^>]*alt="'.$alt.'"[^>]*>/s', $html, $img), $alt);
            $this->assertStringContainsString($attribute, $img[0]);
        }
        $this->assertStringContainsString('fm=webp', $html);
        $this->assertStringNotContainsString('/storage/photo.jpg', $html);
    }

    public function test_social_icons_are_inline(): void
    {
        foreach (['linkedin', 'twitter', 'instagram', 'facebook', 'youtube', 'tiktok', 'whatsapp'] as $platform) {
            $this->assertStringContainsString('<svg', view('public.components.social-icon', ['platform' => $platform])->render());
        }
    }

    public function test_cookie_toggles_have_valid_expressions(): void
    {
        $html = view('public.components.cookie-banner')->render();

        foreach (['analytics', 'marketing'] as $category) {
            $this->assertStringContainsString(":class=\"preferences.{$category} ? 'bg-[#00346f]' : 'bg-[#CBD5E1]'\"", $html);
        }
    }
}
