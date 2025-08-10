<?php
declare(strict_types = 1);

namespace App\Service\Image\UserImageUploader;

interface ImageUploaderInterface
{
    public function setUserId(int $userId): self;
}
