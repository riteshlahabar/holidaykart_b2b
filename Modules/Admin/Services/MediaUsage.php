<?php

namespace Modules\Admin\Services;

use App\Models\BlogPost;
use App\Models\Destination;
use App\Models\Hotel;
use App\Models\Media;
use App\Models\Setting;
use App\Models\TransferRoute;
use App\Models\TransferVehicle;
use App\Models\TravelPackage;

/** Finds out whether an uploaded file is still shown somewhere on the site. */
class MediaUsage
{
    private const COLUMNS = [
        Destination::class => ['featured_image', 'gallery'],
        Hotel::class => ['featured_image', 'images'],
        TravelPackage::class => ['featured_image', 'gallery_images'],
        BlogPost::class => ['featured_image', 'content'],
        TransferRoute::class => ['image', 'gallery_images'],
        TransferVehicle::class => ['image'],
        Setting::class => ['value'],
    ];

    /** File names are unique, so the name alone is enough. JSON columns store the slashes escaped. */
    public function isUsed(Media $media): bool
    {
        $name = basename((string) $media->filepath);

        foreach (self::COLUMNS as $model => $columns) {
            if ($name !== '' && $model::query()->whereAny($columns, 'like', '%'.$name.'%')->exists()) {
                return true;
            }
        }

        return false;
    }
}
