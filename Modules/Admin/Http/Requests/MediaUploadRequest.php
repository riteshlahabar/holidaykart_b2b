<?php

namespace Modules\Admin\Http\Requests;

use Modules\Admin\Services\MediaService;

class MediaUploadRequest extends AdminRequest
{
    public function rules(): array
    {
        $extensions = $this->isVideo() ? 'mp4,webm' : 'png,jpg,jpeg';

        return [
            'file' => [
                'bail', 'required', 'file', 'max:10240',
                'mimetypes:'.implode(',', array_keys($this->allowedTypes())),
                'extensions:'.$extensions,
            ],
            'folder' => ['nullable', 'string', 'max:100', 'regex:'.MediaService::FOLDER_PATTERN],
            'kind' => 'nullable|in:photo,video',
        ];
    }

    public function messages(): array
    {
        $wrongType = $this->isVideo() ? 'Only MP4 and WebM videos are allowed.' : 'Only PNG and JPEG photos are allowed.';

        return [
            'file.required' => 'Choose a file to upload.',
            'file.max' => 'The file must be 10 MB or smaller.',
            'file.mimetypes' => $wrongType,
            'file.extensions' => $wrongType,
            'folder.regex' => 'Use only letters, numbers, spaces, dashes and underscores in the folder name.',
        ];
    }

    /** @return array<string, string> */
    public function allowedTypes(): array
    {
        return $this->isVideo() ? MediaService::VIDEOS : MediaService::PHOTOS;
    }

    private function isVideo(): bool
    {
        return $this->input('kind') === 'video';
    }
}
