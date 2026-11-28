<?php

namespace App\Http\Controllers;

use App\Support\DataSaver;
use App\Support\Img;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ImageController extends Controller
{
    /**
     * Make (once) and send a smaller WebP copy of a stored photo.
     * Later requests for the same size are served as a static file (see Img::url).
     */
    public function resize(int $width, string $path)
    {
        abort_unless(in_array($width, Img::WIDTHS, true) && Img::resizable($path), 404);

        // Private cloud bucket (Supabase in production)
        if (Img::cloud()) {
            $resized = Img::resizedPath($path, $width);

            if (! $stream = $this->bucketStream($resized)) {
                // Not made yet. Resizing a big photo takes a lot of memory, so only one runs at a time;
                // while another is running, the original is sent instead and resized on a later visit.
                $lock = Cache::lock('img-resize', 60);
                if ($lock->get()) {
                    try {
                        Img::make($path, $width);
                    } catch (\Throwable $e) {
                        if (! $e instanceof \RuntimeException) {
                            report($e);
                        }
                    } finally {
                        $lock->release();
                    }
                    $stream = $this->bucketStream($resized);
                }
            }

            return $stream
                ? $this->streamResponse($stream, 'image/webp')
                // Short cache: this address should show the smaller copy once it exists
                : $this->sendOriginal($path, 'public, max-age=300');
        }

        try {
            $resized = Img::make($path, $width);
        } catch (\RuntimeException) {
            abort(404); // missing file or not an image
        } catch (\Throwable $e) {
            // The server can't resize (e.g. GD extension missing): send the original instead of a broken image
            report($e);

            return redirect(Img::original($path), 302);
        }

        return response()->file(Storage::disk('public')->path($resized), [
            'Content-Type' => 'image/webp',
            'Cache-Control' => self::CACHE_FOREVER,
        ]);
    }

    /**
     * An uploaded file as stored (original photo, blog video) from the private bucket.
     */
    public function media(string $path)
    {
        abort_unless(Img::cloud() && Img::servable($path), 404);

        return $this->sendOriginal($path, self::CACHE_FOREVER);
    }

    /** Upload names are random and never reused, so browsers can keep them for good */
    private const CACHE_FOREVER = 'public, max-age=31536000, immutable';

    private const IMAGE_TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'];

    /**
     * Photos are streamed from the bucket (never held whole in memory); videos are handed off to a
     * short-lived signed bucket link, so the browser can stream and seek them without going through PHP.
     */
    private function sendOriginal(string $path, string $cacheControl)
    {
        $type = self::IMAGE_TYPES[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;

        if (! $type) {
            return redirect(Storage::disk('public')->temporaryUrl($path, now()->addHours(2)), 302)
                ->header('Cache-Control', 'private, max-age=3600');
        }

        $stream = $this->bucketStream($path);
        abort_unless($stream, 404);

        return $this->streamResponse($stream, $type, $cacheControl);
    }

    /** @return resource|null */
    private function bucketStream(string $path)
    {
        try {
            return Storage::disk('public')->readStream($path) ?: null;
        } catch (\Throwable) {
            return null; // not there (yet)
        }
    }

    /** @param resource $stream */
    private function streamResponse($stream, string $type, string $cacheControl = self::CACHE_FOREVER)
    {
        return response()->stream(function () use ($stream) {
            fpassthru($stream);
            fclose($stream);
        }, 200, ['Content-Type' => $type, 'Cache-Control' => $cacheControl]);
    }

    /**
     * The data-saver switch in the footer: on, off, or automatic.
     */
    public function dataSaver(Request $request)
    {
        $mode = $request->validate(['mode' => ['required', Rule::in(['on', 'off', 'auto'])]])['mode'];

        $cookie = $mode === 'auto'
            ? cookie()->forget(DataSaver::COOKIE)
            : cookie(DataSaver::COOKIE, $mode === 'on' ? '1' : '0', 60 * 24 * 365, '/', null, $request->isSecure(), false, false, 'lax');

        $message = match ($mode) {
            'on' => 'Data saver is on: smaller photos and fewer extras.',
            'off' => 'Data saver is off: full-quality photos.',
            default => 'Data saver will switch on automatically on slow connections.',
        };

        return back()->with('success', $message)->withCookie($cookie);
    }
}
