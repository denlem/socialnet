<?php
declare(strict_types = 1);

namespace App\Service\Image;

use Imagick;
use ImagickException;
use ImagickPixel;

class ImagickImageResizer
{
    private Imagick $image;

    //    private $imagePath;

    //    public function __construct(string $imagePath)
    //    {
    //        if (!file_exists($imagePath)) {
    //            throw new \Exception('Файл не найден: ' . $imagePath);
    //        }
    //
    //        $this->imagePath = $imagePath;
    //        $this->image     = new Imagick($imagePath);
    //    }

    /**
     * @throws ImagickException
     */
    public function resize(
        string $imagePath,
        int $width,
        int $height,
        bool $isKeepProportions = true
    ): ?string {
        $this->image = new Imagick($imagePath);
        // Определяем формат изображения
        $format = strtolower($this->image->getImageFormat());

        // Для PNG и WEBP включаем альфа-канал (сохранение прозрачности)
        if ($format === 'png' || $format === 'webp') {
            $this->image->setImageAlphaChannel(Imagick::ALPHACHANNEL_ACTIVATE);
            $this->image->setBackgroundColor(new ImagickPixel('transparent'));
        }

        // Масштабируем изображение
        if ($isKeepProportions) {
            $this->image->resizeImage($width, $height, Imagick::FILTER_LANCZOS, 1, true);
        } else {
            $this->image->resizeImage($width, $height, Imagick::FILTER_LANCZOS, 1, false);
        }

        // Убираем лишний альфа-канал для JPG (если вдруг был прозрачный фон)
        if ($format === 'jpeg' || $format === 'jpg') {
            $this->image->setImageAlphaChannel(Imagick::ALPHACHANNEL_REMOVE);
            $this->image->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN);
        }

        $parts = explode('.', $imagePath);

        $parts[count($parts) - 2] .= '_' . $width . 'x' . $height;
        $outpuPathFile            = implode('.', $parts);

        if ($this->save($outpuPathFile)) {
            return $outpuPathFile;
        }

        return null;
    }

    public function save(string $outputPath, int $quality = 100): bool
    {
        try {
            $format = strtolower(pathinfo($outputPath, PATHINFO_EXTENSION));

            if ($format === 'jpg' || $format === 'jpeg') {
                $this->image->setImageCompressionQuality($quality);
                $this->image->setImageFormat('jpeg');
            } elseif ($format === 'webp') {
                $this->image->setOption('webp:lossless', 'true'); // webp:lossy  - сжатие с потерей качества
                $this->image->setImageFormat('webp');
            } elseif ($format === 'png') {
                $this->image->setImageFormat('png');
            } else {
                return false;
            }

            $this->image->writeImage($outputPath);
            $this->image->clear();

            return true;
        } catch (\Throwable $e) {
            return false;
        }
        //        $this->image->destroy();
    }
}

// Использование:
//try {
//    $resizer = new ImageResizer('input.jpg');
//    $resizer->resize(800, 600);
//    $resizer->save('output.jpg');
//    echo "Изображение успешно изменено и сохранено!";
//} catch (Exception $e) {
//    echo "Ошибка: " . $e->getMessage();
//}