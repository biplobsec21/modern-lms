import { useHttp } from '@inertiajs/react';
import type { RichTextImageUpload } from '@/components/rich-text/editor/image-options';
import type {
    RichTextImages,
    RichTextImageState,
} from '@/components/rich-text/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import {
    index as imageStatus,
    store as uploadImage,
} from '@/routes/organization/courses/lesson-images';

type UploadAnswer = {
    id: string;
    state: RichTextImageState;
    url: string | null;
};

export type LessonImages = {
    /** Sends an image to be stored and checked. Never rejects. */
    upload: (file: File) => Promise<RichTextImageUpload>;
    /** Where the named images stand; null when no answer could be had. */
    status: (ids: string[]) => Promise<RichTextImages | null>;
};

/**
 * The message of an answer that was not a validation error, when the
 * server sent one the author can act on: a file larger than the web server
 * accepts (413) is answered with the reason in words.
 */
function messageOf(error: unknown): string | null {
    const response =
        typeof error === 'object' && error !== null && 'response' in error
            ? (error.response as { status?: unknown; data?: unknown } | null)
            : null;

    if (response?.status !== 413 || typeof response.data !== 'string') {
        return null;
    }

    try {
        const body: unknown = JSON.parse(response.data);
        const message =
            typeof body === 'object' && body !== null && 'message' in body
                ? body.message
                : null;

        return typeof message === 'string' && message !== '' ? message : null;
    } catch {
        // The web server answered with a page of its own, not with ours.
        return null;
    }
}

/**
 * The two image routes of a course, as the rich-text editor uses them
 * (CRS-06; openspec: lesson-content, "Uploading lesson images"): upload a
 * file, and ask where files stand. The server decides who may do either.
 */
export function useLessonImages(courseId: string): LessonImages {
    const organization = useOrganizationSlug();
    const uploads = useHttp<{ image: File | null }, UploadAnswer>({
        image: null,
    });
    const statuses = useHttp<{ ids: string[] }, { images: RichTextImages }>({
        ids: [],
    });

    const upload = async (file: File): Promise<RichTextImageUpload> => {
        // What a 422 said about the file, e.g. "Upload a file of type ...".
        const refused: { reason: string | null } = { reason: null };

        // The request is built from this at once, before anything awaits.
        uploads.transform(() => ({ image: file }));

        try {
            const answer = (await uploads.post(
                uploadImage.url([organization, courseId]),
                {
                    onError: (errors) => {
                        refused.reason = errors.image ?? null;
                    },
                },
            )) as UploadAnswer | undefined;

            return answer
                ? {
                      ok: true,
                      id: answer.id,
                      state: answer.state,
                      url: answer.url,
                  }
                : { ok: false, message: refused.reason };
        } catch (error) {
            return { ok: false, message: messageOf(error) };
        }
    };

    const status = async (ids: string[]): Promise<RichTextImages | null> => {
        statuses.transform(() => ({ ids }));

        try {
            const answer = (await statuses.get(
                imageStatus.url([organization, courseId]),
            )) as { images?: RichTextImages } | undefined;

            return answer?.images ?? null;
        } catch {
            return null;
        }
    };

    return { upload, status };
}
