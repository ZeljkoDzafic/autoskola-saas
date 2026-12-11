<?php

declare(strict_types=1);

namespace App\Domain\Directory;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Galerija slika skole u javnom imeniku.
 *
 * Svaka slika se dekodira i ponovo kodira kroz GD (JPEG), pa metapodaci (EXIF, GPS) ne napustaju server i sadrzaj koji nije
 * stvarna slika se odbija. Fajl ide na privatni disk; javnu sliku servira ruta `schools.gallery.image`.
 */
final class SchoolGallery
{
    public const int MAX_IMAGES = 8;

    public const int MAX_UPLOAD_BYTES = 5 * 1024 * 1024;

    public const int MAX_EDGE = 1600;

    private const string DISK = 'local';

    /** @return array<int, \stdClass> */
    public function forSchool(string $organizationId): array
    {
        return DB::table('school_gallery_images')->where('organization_id', $organizationId)
            ->orderBy('sort_order')->orderBy('created_at')->get(['id', 'path', 'caption', 'width', 'height'])->all();
    }

    /**
     * @throws InvalidArgumentException kad je limit pun, slika prevelika ili sadrzaj nije slika
     */
    public function add(string $organizationId, string $binary, ?string $caption = null): string
    {
        if (strlen($binary) > self::MAX_UPLOAD_BYTES) {
            throw new InvalidArgumentException('too_large');
        }
        $info = @getimagesizefromstring($binary);
        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $info[0] * $info[1] > 12_000_000) {
            throw new InvalidArgumentException('not_an_image');
        }
        $source = @imagecreatefromstring($binary);
        if ($source === false) {
            throw new InvalidArgumentException('not_an_image');
        }

        [$width, $height] = [imagesx($source), imagesy($source)];
        $scale = min(1.0, self::MAX_EDGE / max($width, $height));
        $target = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        if ($target === false) {
            throw new InvalidArgumentException('not_an_image');
        }
        imagefill($target, 0, 0, (int) imagecolorallocate($target, 255, 255, 255));
        imagecopyresampled($target, $source, 0, 0, 0, 0, imagesx($target), imagesy($target), $width, $height);
        ob_start();
        imagejpeg($target, null, 82);
        $jpeg = (string) ob_get_clean();
        [$outW, $outH] = [imagesx($target), imagesy($target)];

        $caption = $caption !== null ? trim($caption) : null;

        return DB::transaction(function () use ($organizationId, $jpeg, $outW, $outH, $caption): string {
            // Zakljucaj red skole da dva istovremena slanja ne predju limit.
            DB::table('organizations')->where('id', $organizationId)->lockForUpdate()->first(['id']);
            $count = DB::table('school_gallery_images')->where('organization_id', $organizationId)->count();
            if ($count >= self::MAX_IMAGES) {
                throw new InvalidArgumentException('limit_reached');
            }
            $path = 'gallery/'.$organizationId.'/'.Str::uuid()->toString().'.jpg';
            Storage::disk(self::DISK)->put($path, $jpeg);
            $id = Str::uuid()->toString();
            DB::table('school_gallery_images')->insert([
                'id' => $id, 'organization_id' => $organizationId, 'path' => $path, 'mime' => 'image/jpeg',
                'width' => $outW, 'height' => $outH, 'bytes' => strlen($jpeg),
                'caption' => $caption === '' ? null : mb_substr((string) $caption, 0, 160),
                'sort_order' => $count,
            ]);

            return $id;
        });
    }

    public function remove(string $organizationId, string $imageId): bool
    {
        $row = DB::table('school_gallery_images')->where('organization_id', $organizationId)->where('id', $imageId)->first(['path']);
        if ($row === null) {
            return false;
        }
        DB::table('school_gallery_images')->where('organization_id', $organizationId)->where('id', $imageId)->delete();
        Storage::disk(self::DISK)->delete($this->path($row));

        return true;
    }

    /** Sadrzaj javne slike aktivne skole, ili null. */
    public function publicContents(string $organizationId, string $imageId): ?string
    {
        $row = DB::table('school_gallery_images as g')->join('organizations as o', 'o.id', '=', 'g.organization_id')
            ->where('o.status', 'active')->where('g.organization_id', $organizationId)->where('g.id', $imageId)->first(['g.path']);
        if ($row === null || ! Storage::disk(self::DISK)->exists($this->path($row))) {
            return null;
        }

        return Storage::disk(self::DISK)->get($this->path($row));
    }

    private function path(object $row): string
    {
        return is_string($row->path ?? null) ? $row->path : '';
    }
}
