import { useRef } from 'react';
import { Field } from '@/components/form/field';
import type { RichTextEditorControls } from '@/components/rich-text/rich-text-editor';
import { LazyRichTextEditor } from '@/components/rich-text/rich-text-editor-lazy';
import type {
    RichTextDocument,
    RichTextImages,
    RichTextIssue,
} from '@/components/rich-text/types';
import { LessonAccessibilityPanel } from '@/features/course-outline/components/lesson-accessibility-panel';
import { useLessonCheck } from '@/features/course-outline/hooks/use-lesson-check';
import { useLessonImages } from '@/features/course-outline/hooks/use-lesson-images';
import type { LessonEditorOptions } from '@/features/course-outline/types';
import { useTranslation } from '@/hooks/use-translation';

export type LessonBodyFieldProps = {
    /** The course's public id: images and the draft check belong to it. */
    courseId: string;
    /** The saved body; null for a new lesson or one without a body. */
    body: RichTextDocument | null;
    /** The saved body's images by file id. */
    images: RichTextImages;
    /** The saved body's accessibility report. */
    issues: RichTextIssue[];
    /** Languages and image limits for the editor. */
    editor: LessonEditorOptions;
    /** The server's error for the body, `errors.body`. */
    error?: string;
};

/**
 * The body of a lesson in the lesson form (CRS-06, CRS-21, A11Y-09): the
 * rich-text editor as the "Body" field, and under it the accessibility
 * report for what is being written. The editor is downloaded when the form
 * is shown; the document is sent with the form as the field `body`.
 */
export function LessonBodyField({
    courseId,
    body,
    images,
    issues,
    editor,
    error,
}: LessonBodyFieldProps) {
    const { t } = useTranslation();
    const lessonImages = useLessonImages(courseId);
    const check = useLessonCheck(courseId, { document: body, issues });
    const controls = useRef<RichTextEditorControls | null>(null);

    return (
        <div className="grid min-w-0 grid-cols-[minmax(0,1fr)] gap-3">
            <Field
                name="body"
                label={t('Body')}
                error={error}
                className="min-w-0 grid-cols-[minmax(0,1fr)]"
            >
                <LazyRichTextEditor
                    defaultValue={body}
                    images={images}
                    languages={editor.languages}
                    image={{
                        ...editor.image,
                        upload: lessonImages.upload,
                        status: lessonImages.status,
                    }}
                    onChange={check.documentChanged}
                    controls={controls}
                />
            </Field>

            <LessonAccessibilityPanel
                issues={check.issues}
                onChoose={(issue) => controls.current?.selectPath(issue.path)}
            />
        </div>
    );
}
