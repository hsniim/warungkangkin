<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageOptimizerService
{
      /**
       * Mengoptimalkan dan menyimpan gambar ke disk yang dipilih ('public' = storage/app/public, 'local' = storage/app/private).
       * Otomatis mengecilkan dimensi, menghapus metadata EXIF/GPS kamera HP, dan menyimpan sebagai WebP
       * (cadangan JPEG bila GD di server tidak mendukung WebP). Kualitas 100 berarti lossless (mis. QRIS agar kode tetap tajam).
       */
      public function storeOptimized(UploadedFile $file, string $directory, int $maxDimension = 1280, int $quality = 78, string $disk = 'public'): string
      {
            $realPath = $file->getRealPath();

            if (! $realPath || ! function_exists('imagecreatefromstring')) {
                  return $file->store($directory, $disk);
            }

            $rawBytes = @file_get_contents($realPath);
            if ($rawBytes === false) {
                  return $file->store($directory, $disk);
            }

            $sourceImage = @imagecreatefromstring($rawBytes);
            if (! $sourceImage) {
                  return $file->store($directory, $disk);
            }

            $origWidth = imagesx($sourceImage);
            $origHeight = imagesy($sourceImage);

            if ($origWidth <= 0 || $origHeight <= 0) {
                  imagedestroy($sourceImage);
                  return $file->store($directory, $disk);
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

            $useWebp = function_exists('imagewebp');

            ob_start();
            if ($useWebp) {
                  $webpQuality = $quality >= 100 && defined('IMG_WEBP_LOSSLESS') ? IMG_WEBP_LOSSLESS : min($quality, 100);
                  imagewebp($canvas, null, $webpQuality);
            } else {
                  imagejpeg($canvas, null, min($quality, 100));
            }
            $optimized = ob_get_clean();

            imagedestroy($sourceImage);
            imagedestroy($canvas);

            if (! $optimized) {
                  return $file->store($directory, $disk);
            }

            $relativePath = trim($directory, '/') . '/' . Str::uuid() . ($useWebp ? '.webp' : '.jpg');
            Storage::disk($disk)->put($relativePath, $optimized);

            return $relativePath;
      }
}