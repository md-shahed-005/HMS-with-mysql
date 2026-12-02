<?php

namespace Modules\Hotel\Services;

use App\Services\FileUploadService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;

/**
 * Adds uploaded files to a model's attachments and removes the ones staff
 * ticked for removal. Only attachments of that same model can be removed.
 */
class AttachmentManager
{
    public function __construct(private FileUploadService $files) {}

    /**
     * @param  Model  $model  A model using the HasAttachments trait
     * @param  list<UploadedFile>  $uploads
     * @param  list<int|string>  $removeIds
     */
    public function sync(Model $model, array $uploads, array $removeIds, string $directory, string $disk = 'public'): void
    {
        if ($removeIds !== []) {
            // deleted one by one so each file is removed from the disk as well
            $model->attachments()->whereKey($removeIds)->get()->each->delete();
        }

        foreach ($uploads as $upload) {
            $this->files->attach($model, $upload, $directory, $disk);
        }
    }
}
