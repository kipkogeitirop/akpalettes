<?php

namespace App\Console\Commands;

use App\Models\Artwork;
use App\Support\ArtworkImageProcessor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

#[Signature('artworks:optimize-images')]
#[Description('Resize full-size uploaded artwork photos and give them thumbnails')]
class OptimizeArtworkImages extends Command
{
    public function handle(ArtworkImageProcessor $images): int
    {
        $disk = Storage::disk('public');
        $artworks = Artwork::query()
            ->where('image', 'like', 'artworks/%')
            ->whereColumn('thumbnail', 'image')
            ->get();

        if ($artworks->isEmpty()) {
            $this->components->info('Every uploaded artwork is already optimised.');

            return self::SUCCESS;
        }

        $failed = 0;

        foreach ($artworks as $artwork) {
            $original = $artwork->image;

            if (! $disk->exists($original)) {
                $this->components->warn("{$artwork->title}: image file {$original} is missing.");
                $failed++;

                continue;
            }

            try {
                $artwork->update($images->process((string) $disk->get($original)));
            } catch (Throwable $exception) {
                $this->components->error("{$artwork->title}: {$exception->getMessage()}");
                $failed++;

                continue;
            }

            if (Str::startsWith($original, 'artworks/')) {
                $disk->delete($original);
            }

            $this->components->twoColumnDetail($artwork->title, "{$artwork->width}×{$artwork->height}");
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
