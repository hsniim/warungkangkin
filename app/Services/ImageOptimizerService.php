<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageOptimizerService
{
      /**
       * Mengoptimalkan dan menyimpan gambar ke storage/app/public/{directory}.
       * Otomatis mengecilkan dimensi serta menghapus metadata EXIF/GPS kamera HP.
       */
      public function storeOptimized(UploadedFile $file, string $directory, int $maxDimension = 1280, int $quality = 78): string
      {
            $realPath = $file->getRealPath();

            if (! $realPath || ! function_exists('imagecreatefromstring')) {
                  return $file->store($directory, 'public');
            }

            $rawBytes = @file_get_contents($realPath);
            if ($rawBytes === false) {
                  return $file->store($directory, 'public');
            }

            $sourceImage = @imagecreatefromstring($rawBytes);
            if (! $sourceImage) {
                  return $file->store($directory, 'public');
            }

            $origWidth = imagesx($sourceImage);
            $origHeight = imagesy($sourceImage);

            if ($origWidth <= 0 || $origHeight <= 0) {
                  imagedestroy($sourceImage);
                  return $file->store($directory, 'public');
            }

            $newWidth = $origWidth;
            $newHeight = $origHeight;

            if ($origWidth > $maxDimension || $origHeight > $maxDimension) {
                  if ($origWidth > $origHeight) {
                        $newHeight = (int) round(($origHeight * $maxDimension) / $origWidth);
                        $newWidth = $maxDimension;
                  } else {
                        $newWidth = (int) round(($origWidth * $maxDimension) / $origHeight);
                        $newHeight = $maxDimension;
                  }
            }

            $canvas = imagecreatetruecolor($newWidth, $newHeight);
            // Isi latar putih jika sumber gambar PNG transparan
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefill($canvas, 0, 0, $white);

            imagecopyresampled($canvas, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);

            ob_start();
            imagejpeg($canvas, null, $quality);
            $optimizedJpeg = ob_get_clean();

            imagedestroy($sourceImage);
            imagedestroy($canvas);

            if (! $optimizedJpeg) {
                  return $file->store($directory, 'public');
            }

            $relativePath = trim($directory, '/') . '/' . Str::uuid() . '.jpg';
            Storage::disk('public')->put($relativePath, $optimizedJpeg);

            return $relativePath;
      }
}