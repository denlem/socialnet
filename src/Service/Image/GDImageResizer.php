<?php
declare(strict_types = 1);

namespace App\Service\Image;

class GDImageResizer
{
    function resizeImageGD($sourcePath, $destPath, $newWidth, $newHeight) {
        $imageInfo = getimagesize($sourcePath);
        $mime = $imageInfo['mime'];

        switch ($mime) {
            case 'image/jpeg':
                $image = imagecreatefromjpeg($sourcePath);
                break;
            case 'image/png':
                $image = imagecreatefrompng($sourcePath);
                break;
            case 'image/webp':
                $image = imagecreatefromwebp($sourcePath);
                break;
            default:
                throw new Exception("Неподдерживаемый формат: " . $mime);
        }

        // Создание нового изображения нужного размера
        $newImage = imagecreatetruecolor($newWidth, $newHeight);

        // Сохраняем прозрачность для PNG
        if ($mime == 'image/png' || $mime == 'image/webp') {
            imagealphablending($newImage, false);
            imagesavealpha($newImage, true);
        }

        // Масштабирование
        imagecopyresampled($newImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, imagesx($image), imagesy($image));

        // Сохранение в новый файл
        switch ($mime) {
            case 'image/jpeg':
                imagejpeg($newImage, $destPath, 90);
                break;
            case 'image/png':
                imagepng($newImage, $destPath, 9);
                break;
            case 'image/webp':
                imagewebp($newImage, $destPath, 90);
                break;
        }

        imagedestroy($image);
        imagedestroy($newImage);
    }
}
