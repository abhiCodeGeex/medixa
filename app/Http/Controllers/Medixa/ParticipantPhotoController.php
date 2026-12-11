<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\Participant;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Participant photo (identity info). Stored privately on the 'local' disk and only served through
 * these routes: everyone with access may see it, the owner and users with Edit Profile may
 * upload/remove it, and the public scan
 * page may show it only while the ID is active and the public emergency view is on.
 */
class ParticipantPhotoController extends Controller
{
    private const MAX_SIZE = 600;

    public function show(Request $request, Participant $participant): Response
    {
        abort_unless(app(SectionPermissions::class)->hasAccess($request->user(), $participant), 403);

        return $this->serve($participant);
    }

    /** GET /m/{token}/photo - photo for the guest emergency view. */
    public function scan(string $token): Response
    {
        $participant = Participant::query()->where('scan_token', $token)->first();

        abort_if(! $participant || ! $participant->id_active || ! config('medixa.public_emergency_view', true), 404);

        return $this->serve($participant);
    }

    public function update(Request $request, Participant $participant, AccessLogger $logger): RedirectResponse
    {
        abort_unless(app(SectionPermissions::class)->canEditProfile($request->user(), $participant), 403);

        $request->validate([
            'photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $old = $participant->photo_path;
        $path = $this->store($request->file('photo'), $participant);

        $participant->update(['photo_path' => $path]);

        if ($old && $old !== $path) {
            Storage::disk('local')->delete($old);
        }

        $logger->log($participant, 'participant_updated', null, 'portal', 'Photo updated');

        return $this->back($request, $participant)->with('status', 'Photo updated.');
    }

    public function destroy(Request $request, Participant $participant, AccessLogger $logger): RedirectResponse
    {
        abort_unless(app(SectionPermissions::class)->canEditProfile($request->user(), $participant), 403);

        if ($participant->photo_path) {
            Storage::disk('local')->delete($participant->photo_path);
            $participant->update(['photo_path' => null]);
            $logger->log($participant, 'participant_updated', null, 'portal', 'Photo removed');
        }

        return $this->back($request, $participant)->with('status', 'Photo removed.');
    }

    /** The owner changes the photo on the edit page, users with Edit Profile on the patient page. */
    private function back(Request $request, Participant $participant): RedirectResponse
    {
        return app(SectionPermissions::class)->isOwner($request->user(), $participant)
            ? redirect()->route('medixa.participants.edit', $participant)
            : redirect()->route('medixa.participants.show', $participant);
    }

    private function serve(Participant $participant): Response
    {
        $path = $participant->photo_path;
        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Robots-Tag' => 'noindex, nofollow',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Stores the upload under medixa/participants/{id}/, re-encoded to max 600px when GD can read it. */
    private function store(UploadedFile $file, Participant $participant): string
    {
        $dir = 'medixa/participants/'.$participant->id;
        $random = Str::random(24);

        $resized = $this->resize($file);
        if ($resized !== null) {
            [$bytes, $ext] = $resized;
            $path = $dir.'/photo-'.$random.'.'.$ext;
            Storage::disk('local')->put($path, $bytes);

            return $path;
        }

        $ext = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        $ext = $ext === 'jpeg' ? 'jpg' : $ext;

        return $file->storeAs($dir, 'photo-'.$random.'.'.$ext, 'local');
    }

    /** @return array{0: string, 1: string}|null re-encoded bytes + extension, or null to keep the original */
    private function resize(UploadedFile $file): ?array
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $contents = @file_get_contents($file->getRealPath());
        $source = $contents === false ? false : @imagecreatefromstring($contents);
        if ($source === false) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, self::MAX_SIZE / max($width, $height, 1));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $target = imagecreatetruecolor($newWidth, $newHeight);
        $isPng = $file->getMimeType() === 'image/png';
        if ($isPng) {
            imagealphablending($target, false);
            imagesavealpha($target, true);
        }
        imagecopyresampled($target, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        $ok = $isPng ? imagepng($target, null, 6) : imagejpeg($target, null, 85);
        $bytes = (string) ob_get_clean();

        return $ok && $bytes !== '' ? [$bytes, $isPng ? 'png' : 'jpg'] : null;
    }
}
