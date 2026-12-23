<?php

namespace App\Http\Controllers\CourseOutline;

use App\Actions\Files\StoreUpload;
use App\Data\LessonImageStatus;
use App\Domain\Courses\OutlineRules;
use App\Domain\Files\FilePurpose;
use App\Domain\Files\UploadRefused;
use App\Http\Controllers\Controller;
use App\Http\Requests\CourseOutline\UploadLessonImageRequest;
use App\Models\Course;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Images for lesson bodies (CRS-06; openspec: lesson-content). The lesson
 * editor calls these without leaving the page: an upload goes through the
 * file checks and starts in quarantine (SEC-08), and the status answer says
 * when a file may be shown. A lesson starts using an image only when it is
 * saved with the image in its body.
 */
class LessonImageController extends Controller
{
    /**
     * Where the named images stand for this person, with a fresh link for
     * each one that may be shown.
     */
    public function index(Request $request, Organization $organization, Course $course): JsonResponse
    {
        Gate::authorize('view', [$course, $organization]);

        $ids = array_filter((array) $request->query('ids', []), is_string(...));

        abort_if(count($ids) > OutlineRules::MAX_IMAGES_PER_LESSON, 422);

        return response()->json(['images' => (object) LessonImageStatus::map($this->actor($request), $organization, array_values($ids))]);
    }

    public function store(UploadLessonImageRequest $request, Organization $organization, Course $course, StoreUpload $storeUpload): JsonResponse
    {
        try {
            $file = $storeUpload->handle($this->actor($request), $organization, FilePurpose::LessonImage, $request->upload());
        } catch (UploadRefused $refused) {
            throw ValidationException::withMessages(['image' => $refused->translated()]);
        }

        // With a queue the check is still to come; with none it has run.
        return response()->json(['id' => $file->public_id, ...LessonImageStatus::of($organization, $file->refresh())], 201);
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();

        abort_if(! $actor instanceof User, 403);

        return $actor;
    }
}
