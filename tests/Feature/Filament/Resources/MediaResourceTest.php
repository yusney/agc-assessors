<?php

declare(strict_types=1);

namespace Tests\Feature\Filament\Resources;

use AGC\Filament\Resources\Curator\CustomMediaResource;
use AGC\Filament\Resources\Curator\Pages\CustomListMedia;
use Awcodes\Curator\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Auth\RoleTestSetupTrait;
use Tests\TestCase;

final class MediaResourceTest extends TestCase
{
    use RefreshDatabase;
    use RoleTestSetupTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRolesAndPermissions();
        $this->withoutVite();
        config(['curator.glide_token' => 'test-token']);
        Storage::fake('public');
        $this->actingAs($this->userWithRole('super_admin'));
    }

    public function test_configured_curator_classes_exist(): void
    {
        $this->assertTrue(class_exists(config('curator.resource.resource')));
        $this->assertTrue(class_exists(config('curator.resource.schemas.form')));
        $this->assertTrue(class_exists(config('curator.resource.tables.table')));
    }

    public function test_media_pages_render(): void
    {
        $media = Media::create([
            'disk' => 'public', 'directory' => null, 'visibility' => 'public',
            'name' => 'photo', 'path' => 'photo.png', 'type' => 'image/png', 'ext' => 'png',
            'width' => 10, 'height' => 10, 'size' => 100,
        ]);
        Storage::disk('public')->put('photo.png', UploadedFile::fake()->image('photo.png', 10, 10)->getContent());

        $this->get(CustomMediaResource::getUrl('index', panel: 'admin'))->assertOk()->assertSee('photo');
        $this->get(CustomMediaResource::getUrl('create', panel: 'admin'))->assertOk();
        $this->get(CustomMediaResource::getUrl('edit', ['record' => $media], panel: 'admin'))->assertOk();
    }

    public function test_multi_upload_uses_the_detected_type_for_the_stored_extension(): void
    {
        $image = UploadedFile::fake()->image('photo.png', 10, 10);
        $disguised = UploadedFile::fake()->createWithContent('photo.html', $image->getContent());

        Livewire::test(CustomListMedia::class)
            ->callAction('multiUpload', data: ['files' => [$disguised]])
            ->assertHasNoActionErrors();

        $media = Media::query()->sole();

        $this->assertSame('png', $media->ext);
        $this->assertStringEndsWith('.png', $media->path);
        Storage::disk('public')->assertExists($media->path);
    }
}
