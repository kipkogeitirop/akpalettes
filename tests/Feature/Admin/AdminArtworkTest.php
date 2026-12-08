<?php

namespace Tests\Feature\Admin;

use App\Models\Artwork;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminArtworkTest extends TestCase
{
    public function test_admin_can_create_an_artwork_with_an_image(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->post('/admin/artworks', [
                'title' => 'A New Story',
                'category' => 'Nature',
                'alt' => 'A bright painting of flowers',
                'description' => 'A study of colour and nature.',
                'image' => UploadedFile::fake()->image('flowers.jpg', 800, 1000),
                'availability' => 'available',
                'medium' => 'Acrylic on canvas',
                'dimensions' => '50 × 70 cm',
                'featured' => true,
                'in_hero' => true,
                'is_published' => true,
                'sort_order' => 20,
            ])
            ->assertRedirectToRoute('admin.artworks.index')
            ->assertSessionHasNoErrors();

        $artwork = Artwork::query()->where('slug', 'a-new-story')->firstOrFail();

        $this->assertModelExists($artwork);
        $this->assertDatabaseHas('artworks', [
            'slug' => 'a-new-story',
            'availability' => 'available',
            'medium' => 'Acrylic on canvas',
            'dimensions' => '50 × 70 cm',
            'featured' => true,
            'in_hero' => true,
            'is_published' => true,
            'width' => 800,
            'height' => 1000,
        ]);
        Storage::disk('public')->assertExists($artwork->image);

        $this->get('/gallery')
            ->assertInertia(fn (Assert $page) => $page
                ->where('artworks.0.slug', 'ardhanarishvara')
                ->has('artworks', 15));
    }

    public function test_admin_can_update_and_unpublish_an_artwork_without_replacing_its_image(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $artwork = Artwork::query()->where('slug', 'ardhanarishvara')->firstOrFail();

        $this->actingAs($admin)
            ->put("/admin/artworks/{$artwork->id}", [
                'title' => 'A Quiet Balance',
                'category' => 'Indian traditions',
                'alt' => 'A deity in a mural painting',
                'description' => 'A revised story.',
                'availability' => 'sold',
                'featured' => false,
                'in_hero' => false,
                'is_published' => false,
                'sort_order' => 0,
            ])
            ->assertRedirectToRoute('admin.artworks.index')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('artworks', [
            'id' => $artwork->id,
            'slug' => 'ardhanarishvara',
            'image' => '/images/artworks/ardhanarishvara.jpg',
            'is_published' => false,
        ]);

        $this->get('/gallery/ardhanarishvara')->assertNotFound();
    }

    public function test_artwork_form_rejects_an_invalid_category_and_image_type(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->from('/admin/artworks/create')
            ->post('/admin/artworks', [
                'title' => 'Unsafe Upload',
                'category' => 'Not a gallery category',
                'alt' => 'Artwork description',
                'description' => 'A description.',
                'image' => UploadedFile::fake()->create('picture.svg', 100, 'image/svg+xml'),
                'availability' => 'reserved',
                'featured' => false,
                'in_hero' => false,
                'is_published' => true,
                'sort_order' => 0,
            ])
            ->assertRedirect('/admin/artworks/create')
            ->assertSessionHasErrors(['category', 'image', 'availability']);

        $this->assertDatabaseMissing('artworks', ['slug' => 'unsafe-upload']);
    }

    public function test_admin_can_remove_an_artwork_and_its_uploaded_image(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $path = UploadedFile::fake()->image('painting.jpg')->store('artworks', 'public');
        $artwork = Artwork::query()->create([
            'title' => 'Temporary Study',
            'slug' => 'temporary-study',
            'category' => 'Nature',
            'alt' => 'A temporary study',
            'description' => 'A temporary study.',
            'image' => $path,
            'thumbnail' => $path,
            'featured' => false,
            'is_published' => false,
            'sort_order' => 100,
        ]);

        $this->actingAs($admin)
            ->delete("/admin/artworks/{$artwork->id}")
            ->assertRedirectToRoute('admin.artworks.index');

        $this->assertModelMissing($artwork);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_large_phone_photos_are_resized_with_a_separate_thumbnail(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->post('/admin/artworks', [
                'title' => 'Big Canvas',
                'category' => 'Nature',
                'alt' => 'A large painting',
                'description' => 'Photographed on a phone.',
                'image' => UploadedFile::fake()->image('phone-photo.png', 4000, 3000),
                'featured' => false,
                'in_hero' => false,
                'is_published' => true,
                'sort_order' => 30,
            ])
            ->assertSessionHasNoErrors();

        $artwork = Artwork::query()->where('slug', 'big-canvas')->firstOrFail();
        $disk = Storage::disk('public');

        $this->assertSame([1600, 1200], [$artwork->width, $artwork->height]);
        $this->assertNotSame($artwork->image, $artwork->thumbnail);
        $this->assertStringEndsWith('.jpg', $artwork->image);
        $this->assertSame([1600, 1200], array_slice(getimagesizefromstring($disk->get($artwork->image)), 0, 2));
        $this->assertSame([800, 600], array_slice(getimagesizefromstring($disk->get($artwork->thumbnail)), 0, 2));
    }

    public function test_replacing_an_image_removes_the_old_image_and_thumbnail(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $artwork = Artwork::query()->create([
            'title' => 'Second Draft',
            'slug' => 'second-draft',
            'category' => 'Nature',
            'alt' => 'A second draft',
            'description' => 'A second draft.',
            'image' => UploadedFile::fake()->image('old.jpg')->store('artworks', 'public'),
            'thumbnail' => UploadedFile::fake()->image('old-sm.jpg')->store('artworks', 'public'),
            'featured' => false,
            'is_published' => true,
            'sort_order' => 40,
        ]);
        $oldImages = [$artwork->image, $artwork->thumbnail];

        $this->actingAs($admin)
            ->put("/admin/artworks/{$artwork->id}", [
                ...$artwork->only(['title', 'slug', 'category', 'alt', 'description', 'featured', 'is_published', 'sort_order']),
                'in_hero' => false,
                'image' => UploadedFile::fake()->image('new.jpg', 1200, 900),
            ])
            ->assertSessionHasNoErrors();

        $artwork->refresh();

        Storage::disk('public')->assertMissing($oldImages);
        Storage::disk('public')->assertExists([$artwork->image, $artwork->thumbnail]);
    }
}
