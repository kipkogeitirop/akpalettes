<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArtworkAvailability;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreArtworkRequest;
use App\Http\Requests\Admin\UpdateArtworkRequest;
use App\Models\Artwork;
use App\Support\ArtworkCatalog;
use App\Support\ArtworkImageProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Response;
use RuntimeException;

class ArtworkController extends Controller
{
    public function __construct(private ArtworkImageProcessor $images) {}

    public function index(): Response
    {
        return inertia('Admin/Artworks/Index', [
            'artworks' => Artwork::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'title', 'slug', 'category', 'availability', 'image', 'is_published', 'featured', 'in_hero', 'sort_order'])
                ->map(fn (Artwork $artwork): array => [
                    ...$artwork->only(['id', 'title', 'slug', 'category', 'is_published', 'featured', 'in_hero', 'sort_order']),
                    'availability_label' => $artwork->availability?->label(),
                    'image_url' => ArtworkCatalog::imageUrl($artwork->image),
                ])
                ->all(),
        ]);
    }

    public function create(): Response
    {
        return inertia('Admin/Artworks/Form', [
            'artwork' => null,
            'categories' => ArtworkCatalog::Categories,
            'availabilities' => $this->availabilityOptions(),
        ]);
    }

    public function store(StoreArtworkRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = $this->generateUniqueSlug($data['title']);
        $data = [...$data, ...$this->storeImage($request->file('image'))];

        Artwork::query()->create($data);

        return redirect()->route('admin.artworks.index')->with('success', 'Artwork added to your collection.');
    }

    public function edit(Artwork $artwork): Response
    {
        return inertia('Admin/Artworks/Form', [
            'artwork' => [
                ...$artwork->toArray(),
                'image_url' => ArtworkCatalog::imageUrl($artwork->image),
            ],
            'categories' => ArtworkCatalog::Categories,
            'availabilities' => $this->availabilityOptions(),
        ]);
    }

    public function update(UpdateArtworkRequest $request, Artwork $artwork): RedirectResponse
    {
        $data = $request->validated();

        $oldImages = [];

        if ($request->hasFile('image')) {
            $oldImages = array_unique([$artwork->image, $artwork->thumbnail]);
            $data = [...$data, ...$this->storeImage($request->file('image'))];
        } else {
            unset($data['image']);
        }

        $artwork->update($data);

        foreach ($oldImages as $oldImage) {
            $this->deleteUploadedImage($oldImage);
        }

        return redirect()->route('admin.artworks.index')->with('success', 'Artwork updated.');
    }

    public function destroy(Artwork $artwork): RedirectResponse
    {
        $image = $artwork->image;
        $thumbnail = $artwork->thumbnail;

        $artwork->delete();

        $this->deleteUploadedImage($image);

        if ($thumbnail !== $image) {
            $this->deleteUploadedImage($thumbnail);
        }

        return redirect()->route('admin.artworks.index')->with('success', 'Artwork removed.');
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function availabilityOptions(): array
    {
        return array_map(
            fn (ArtworkAvailability $availability): array => ['value' => $availability->value, 'label' => $availability->label()],
            ArtworkAvailability::cases(),
        );
    }

    private function generateUniqueSlug(string $title): string
    {
        $baseSlug = Str::slug($title) ?: 'artwork';
        $slug = $baseSlug;
        $suffix = 2;

        while (Artwork::query()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    private function deleteUploadedImage(?string $path): void
    {
        if ($path !== null && Str::startsWith($path, 'artworks/') && Storage::disk('public')->exists($path)) {
            if (! Storage::disk('public')->delete($path)) {
                throw new RuntimeException('An uploaded artwork image could not be removed.');
            }
        }
    }

    /**
     * @return array{image: string, thumbnail: string, width: int, height: int}
     */
    private function storeImage(UploadedFile $image): array
    {
        return $this->images->process($image->get());
    }
}
