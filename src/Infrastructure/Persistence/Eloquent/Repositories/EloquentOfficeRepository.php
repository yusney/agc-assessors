<?php

declare(strict_types=1);

namespace AGC\Infrastructure\Persistence\Eloquent\Repositories;

use AGC\Domain\Offices\Entities\Office;
use AGC\Domain\Offices\Repositories\OfficeRepositoryInterface;
use AGC\Domain\Shared\ValueObjects\TranslatableString;
use AGC\Infrastructure\Media\ResizedImage;
use AGC\Infrastructure\Persistence\Eloquent\Models\EloquentOffice;
use Awcodes\Curator\Models\Media;

final class EloquentOfficeRepository implements OfficeRepositoryInterface
{
    public function findAllActive(): array
    {
        return EloquentOffice::where('is_active', true)
            ->get()
            ->map(fn (EloquentOffice $m) => $this->map($m))
            ->all();
    }

    public function findAll(): array
    {
        return EloquentOffice::all()
            ->map(fn (EloquentOffice $m) => $this->map($m))
            ->all();
    }

    public function findActiveBySlug(string $slug, string $locale): ?Office
    {
        $offices = $this->findAllActive();

        foreach ($offices as $office) {
            if ($office->publicSlug($locale) === $slug) {
                return $office;
            }
        }

        return null;
    }

    private function map(EloquentOffice $model): Office
    {
        $translatableFactory = static function (string $field) use ($model): ?TranslatableString {
            $translations = $model->getTranslations($field);
            if ($translations === []) {
                return null;
            }

            return new TranslatableString($translations);
        };

        return new Office(
            id: $model->id,
            name: new TranslatableString($model->getTranslations('name')),
            address: new TranslatableString($model->getTranslations('address')),
            city: new TranslatableString($model->getTranslations('city')),
            description: new TranslatableString($model->getTranslations('description') ?: []),
            openingHours: $translatableFactory('opening_hours'),
            serviceArea: $translatableFactory('service_area'),
            imageAlt: $translatableFactory('image_alt'),
            slug: $translatableFactory('slug'),
            managerName: $translatableFactory('manager_name'),
            managerRole: $translatableFactory('manager_role'),
            managerBio: $translatableFactory('manager_bio'),
            phone: $model->phone,
            email: $model->email,
            lat: $model->lat,
            lng: $model->lng,
            coverUrl: $model->cover_media_id
                ? ResizedImage::url(Media::find($model->cover_media_id), 1200)
                : null,
            isActive: (bool) $model->is_active,
        );
    }
}
