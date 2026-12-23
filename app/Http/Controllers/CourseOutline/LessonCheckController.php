<?php

namespace App\Http\Controllers\CourseOutline;

use App\Domain\RichText\DocumentTooLarge;
use App\Domain\RichText\InvalidDocument;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Organization;
use App\Support\RichText\DocumentInput;
use App\Support\RichText\RichText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * The accessibility check on a lesson body that is still being written
 * (A11Y-09; openspec: rich-text, "The check runs while authoring"). Nothing
 * is stored: the draft is cleaned as it would be on saving and the report
 * is returned.
 */
class LessonCheckController extends Controller
{
    public function __invoke(Request $request, Organization $organization, Course $course): JsonResponse
    {
        Gate::authorize('update', [$course, $organization]);

        try {
            $document = RichText::clean(DocumentInput::decode($request->input('document')));
        } catch (InvalidDocument|DocumentTooLarge $refused) {
            return response()->json(['message' => __($refused->getMessage(), $refused->replacements())], 422);
        }

        return response()->json(['issues' => RichText::report(RichText::check($document))]);
    }
}
