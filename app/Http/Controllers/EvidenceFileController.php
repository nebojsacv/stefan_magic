<?php

namespace App\Http\Controllers;

use App\Models\Questionnaire;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EvidenceFileController extends Controller
{
    /**
     * Evidence belongs to the customer who sent the questionnaire; only they and super admins may open it.
     */
    public function serve(Request $request, string $path): StreamedResponse
    {
        $questionnaireId = (int) strtok($path, '/');
        $questionnaire = Questionnaire::find($questionnaireId);
        $user = $request->user();

        abort_unless($questionnaire && ($user->isSuper() || $questionnaire->user_id === $user->id), 404);
        abort_if(str_contains($path, '..'), 404);

        $storagePath = 'questionnaire-evidence/'.$path;
        $disk = Storage::disk('evidence');

        abort_unless($disk->exists($storagePath), 404);

        $mimeType = $disk->mimeType($storagePath) ?: 'application/octet-stream';
        $disposition = str_starts_with($mimeType, 'image/') ? 'inline' : 'attachment';

        return $disk->response($storagePath, basename($storagePath), [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
        ], $disposition);
    }
}
