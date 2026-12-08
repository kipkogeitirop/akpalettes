<?php

namespace Tests\Feature;

use App\Models\Artwork;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OptimizeArtworkImagesTest extends TestCase
{
    public function test_full_size_uploads_are_resized_and_given_a_thumbnail(): void
    {
        Storage::fake('public');
        $original = UploadedFile::fake()->image('golden-embrace.jpg', 3000, 4000)->store('artworks', 'public');
        $artwork = Artwork::query()->where('slug', 'the-couple')->firstOrFail();
        $artwork->update(['image' => $original, 'thumbnail' => $original, 'width' => 3000, 'height' => 4000]);

        $this->artisan('artworks:optimize-images')->assertSuccessful();

        $artwork->refresh();
        $disk = Storage::disk('public');

        $this->assertSame([1200, 1600], [$artwork->width, $artwork->height]);
        $this->assertNotSame($artwork->image, $artwork->thumbnail);
        $disk->assertExists([$artwork->image, $artwork->thumbnail]);
        $disk->assertMissing($original);
    }

    public function test_it_leaves_bundled_and_already_optimised_images_alone(): void
    {
        Storage::fake('public');

        $this->artisan('artworks:optimize-images')
            ->expectsOutputToContain('already optimised')
            ->assertSuccessful();

        $this->assertDatabaseHas('artworks', [
            'slug' => 'the-couple',
            'image' => '/images/artworks/the-couple.jpg',
        ]);
    }
}
