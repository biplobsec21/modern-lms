<?php

declare(strict_types=1);

namespace App\Support\Audit;

use App\Enums\Feature;
use App\Models\AcademicPeriod;
use App\Models\Branch;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseModule;
use App\Models\Invitation;
use App\Models\Lesson;
use App\Models\LibraryResource;
use App\Models\MediaFile;
use App\Models\Organization;
use App\Models\Program;
use App\Models\Role;
use App\Models\SupportGrant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * The record an audit entry is about, as a snapshot (AUD-02).
 *
 * It holds the public identifier and a readable label, never the numeric id,
 * so the entry stays meaningful after the record is renamed or deleted.
 */
final readonly class AuditSubject
{
    public function __construct(
        public string $type,
        public string $publicId,
        public ?string $label = null,
    ) {}

    /**
     * An optional module (ORG-11): its catalogue key and label. A flag is
     * not a record, so it has no model.
     */
    public static function forFeature(Feature $feature): self
    {
        return new self('feature', $feature->value, $feature->label());
    }

    public static function for(Model $model): self
    {
        return match (true) {
            $model instanceof User => new self('user', $model->public_id, $model->name),
            $model instanceof Organization => new self('organization', $model->public_id, $model->name),
            // The invited mobile number, never the secret invitation code.
            $model instanceof Invitation => new self('invitation', $model->public_id, $model->mobile),
            $model instanceof Branch => new self('branch', $model->public_id, $model->name),
            $model instanceof Role => new self('role', $model->public_id, $model->name),
            $model instanceof AcademicPeriod => new self('period', $model->public_id, $model->name),
            $model instanceof Course => new self('course', $model->public_id, "{$model->code} {$model->title}"),
            $model instanceof CourseCategory => new self('course_category', $model->public_id, $model->name),
            $model instanceof CourseModule => new self('course_module', $model->public_id, $model->title),
            $model instanceof Lesson => new self('lesson', $model->public_id, $model->title),
            $model instanceof LibraryResource => new self('resource', $model->public_id, $model->title),
            $model instanceof Program => new self('program', $model->public_id, "{$model->code} {$model->title}"),
            // The original name as uploaded, never the storage path.
            $model instanceof MediaFile => new self('file', $model->public_id, $model->original_name),
            // Named by the requester, never by anything the organization stores.
            $model instanceof SupportGrant => new self('support_grant', $model->public_id, $model->requester->name),
            default => throw new InvalidArgumentException('No audit subject mapping for '.$model::class.'.'),
        };
    }
}
