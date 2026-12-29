<?php

namespace Tests\Unit;

use App\Http\Helper\Helper;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ReadUploadedImageTest extends TestCase
{
    private function upload(string $name, callable $write): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'img');
        $write($path);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return new UploadedFile($path, $name, null, null, true);
    }

    public function test_avif_and_png_are_converted_to_webp(): void
    {
        if (! function_exists('imageavif')) {
            $this->markTestSkipped('GD has no AVIF support.');
        }
        foreach (['imageavif', 'imagepng'] as $writer) {
            $file = $this->upload('photo', fn ($path) => $writer(imagecreatetruecolor(20, 20), $path));
            $webp = (string) Helper::readUploadedImage($file, 'photo')->resize(65, 96)->encode('webp', 100);
            $this->assertSame([65, 96, IMAGETYPE_WEBP], array_slice(getimagesizefromstring($webp), 0, 3));
        }
    }

    public function test_unreadable_files_return_422(): void
    {
        $corruptAvif = "\0\0\0\x1cftypavif\0\0\0\0avifmif1miaf";
        foreach (['not an image', $corruptAvif] as $content) {
            $file = $this->upload('bad.avif', fn ($path) => file_put_contents($path, $content));
            try {
                Helper::readUploadedImage($file, 'photo');
                $this->fail('Expected a 422 response.');
            } catch (HttpResponseException $e) {
                $this->assertSame(422, $e->getResponse()->getStatusCode());
                $this->assertArrayHasKey('photo', $e->getResponse()->getData(true)['errors']);
            }
        }
    }
}
