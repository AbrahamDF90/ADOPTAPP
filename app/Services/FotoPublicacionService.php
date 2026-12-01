<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Patrón: Service Layer + Storage Pattern.
 *
 * HU-50: guarda una sola foto por publicación, la orienta según EXIF y la
 * reduce a 1600 px de lado mayor en WebP (o JPEG si GD no tiene WebP).
 * La validación de tipo, tamaño y dimensiones ya la hizo `PublicacionRequest`.
 */
class FotoPublicacionService
{
    private const LADO_MAXIMO = 1600;

    /**
     * Guarda la foto y devuelve la ruta relativa en el disco `public`.
     * Si se pasa la foto anterior, la elimina después de guardar la nueva.
     */
    public function guardar(UploadedFile $archivo, ?string $fotoAnterior = null): string
    {
        $imagen = $this->crearImagen($archivo);
        $imagen = $this->orientar($imagen, $archivo);

        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);

        $escala = min(1, self::LADO_MAXIMO / max($ancho, $alto));
        $nuevoAncho = max(1, (int) round($ancho * $escala));
        $nuevoAlto = max(1, (int) round($alto * $escala));

        $nueva = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
        imagealphablending($nueva, false);
        imagesavealpha($nueva, true);
        $transparente = imagecolorallocatealpha($nueva, 0, 0, 0, 127);
        imagefilledrectangle($nueva, 0, 0, $nuevoAncho, $nuevoAlto, $transparente);
        imagecopyresampled($nueva, $imagen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

        [$contenido, $extension] = $this->codificar($nueva);

        imagedestroy($imagen);
        imagedestroy($nueva);

        if ($contenido === false || $contenido === '') {
            throw ValidationException::withMessages([
                'foto' => 'No pudimos procesar la imagen. Probá con otra foto.',
            ]);
        }

        $ruta = 'publicaciones/'.(string) Str::uuid().'.'.$extension;

        if (! Storage::disk('public')->put($ruta, $contenido)) {
            throw ValidationException::withMessages([
                'foto' => 'No pudimos guardar la foto. Intentá de nuevo.',
            ]);
        }

        if ($fotoAnterior && Storage::disk('public')->exists($fotoAnterior)) {
            Storage::disk('public')->delete($fotoAnterior);
        }

        return $ruta;
    }

    private function crearImagen(UploadedFile $archivo): GdImage
    {
        $contenido = @file_get_contents($archivo->getRealPath());
        $imagen = $contenido === false ? false : @imagecreatefromstring($contenido);

        if ($imagen === false) {
            throw ValidationException::withMessages([
                'foto' => 'La foto no es una imagen válida.',
            ]);
        }

        return $imagen;
    }

    private function orientar(GdImage $imagen, UploadedFile $archivo): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $imagen;
        }

        $exif = @exif_read_data($archivo->getRealPath());
        $orientacion = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        $fondo = imagecolorallocatealpha($imagen, 255, 255, 255, 127);

        $rotada = match ($orientacion) {
            3 => imagerotate($imagen, 180, $fondo),
            6 => imagerotate($imagen, -90, $fondo),
            8 => imagerotate($imagen, 90, $fondo),
            default => $imagen,
        };

        if ($rotada === false) {
            return $imagen;
        }

        if ($rotada !== $imagen) {
            imagedestroy($imagen);
        }

        return $rotada;
    }

    /**
     * @return array{0: string|false, 1: string}
     */
    private function codificar(GdImage $imagen): array
    {
        ob_start();

        $extension = 'webp';

        if (function_exists('imagewebp')) {
            imagewebp($imagen, null, 80);
        } else {
            $extension = 'jpg';
            imagejpeg($imagen, null, 85);
        }

        return [ob_get_clean(), $extension];
    }
}
