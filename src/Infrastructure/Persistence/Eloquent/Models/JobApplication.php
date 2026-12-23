<?php

declare(strict_types=1);

namespace AGC\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

final class JobApplication extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'name',
        'last_name',
        'email',
        'phone',
        'department',
        'message',
        'cv_path',
        'privacy_accepted',
        'ip_address',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'privacy_accepted' => 'boolean',
    ];

    protected static function booted(): void
    {
        self::deleted(static function (self $application): void {
            if ($application->cv_path !== null) {
                Storage::disk('private')->delete($application->cv_path);
            }
        });
    }

    public function cvDownloadName(): string
    {
        $name = str_replace(['/', '\\', '%'], '-', $this->name.'_'.$this->last_name);

        return 'CV_'.$name.'.'.pathinfo((string) $this->cv_path, PATHINFO_EXTENSION);
    }
}
