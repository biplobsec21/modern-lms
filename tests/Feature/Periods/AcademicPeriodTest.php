<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Enums\SystemRole;
use App\Models\AcademicPeriod;
use App\Models\Organization;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../Users/Support.php';

/*
 * Settings → Periods: an organization's academic and training periods
 * (ORG-03, ORG-14), who manages them, and their audit entries (AUD-01).
 */

beforeEach(function () {
    $this->withoutVite();

    ['organization' => $this->organization, 'owner' => $this->owner, 'admin' => $this->admin] = organizationWithStaff();
    $this->manager = organizationUser($this->organization, SystemRole::TrainingManager);
    $this->teacher = organizationUser($this->organization, SystemRole::Teacher);
});

/**
 * @param  array<string, string>  $overrides
 * @return array<string, string>
 */
function periodForm(array $overrides = []): array
{
    return [
        'name' => '2027 Intake 1',
        'starts_on' => '2027-01-01',
        'ends_on' => '2027-06-30',
        'grades_close_on' => '2027-07-15',
        ...$overrides,
    ];
}

/**
 * @param  array<string, mixed>  $attributes
 */
function period(Organization $organization, array $attributes = []): AcademicPeriod
{
    return AcademicPeriod::factory()->create(['organization_id' => $organization->id, ...$attributes]);
}

/**
 * @return list<string>
 */
function periodNames(Organization $organization): array
{
    return withinOrganization($organization, fn () => AcademicPeriod::query()->orderBy('name')->pluck('name')->all());
}

function periodsUrl(Organization $organization, ?AcademicPeriod $period = null): string
{
    return $period === null
        ? route('organization.periods.index', ['organization' => $organization])
        : route('organization.periods.update', ['organization' => $organization, 'period' => $period]);
}

describe('listing', function () {
    it('lists the periods newest start date first, as calendar days', function () {
        period($this->organization, ['name' => 'Older', 'starts_on' => '2026-01-01', 'ends_on' => '2026-06-30', 'grades_close_on' => '2026-07-15']);
        $newer = period($this->organization, ['name' => 'Newer', 'starts_on' => '2027-01-01', 'ends_on' => '2027-06-30', 'grades_close_on' => '2027-07-15']);

        $this->actingAs($this->manager)
            ->get(periodsUrl($this->organization))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('organizations/periods/index', false)
                ->has('periods', 2)
                ->where('periods.0', [
                    'id' => $newer->public_id,
                    'name' => 'Newer',
                    'startsOn' => '2027-01-01',
                    'endsOn' => '2027-06-30',
                    'gradesCloseOn' => '2027-07-15',
                ])
                ->where('periods.1.name', 'Older'));
    });

    it('lists only the organization\'s own periods', function () {
        period(Organization::factory()->create(), ['name' => 'Elsewhere']);
        period($this->organization, ['name' => 'Here']);

        $this->actingAs($this->owner)
            ->get(periodsUrl($this->organization))
            ->assertInertia(fn (Assert $page) => $page->has('periods', 1)->where('periods.0.name', 'Here'));
    });

    it('shares period:manage with permitted members only', function (string $who, bool $holds) {
        $this->actingAs($this->{$who})
            ->get(route('dashboard', ['organization' => $this->organization]))
            ->assertInertia(fn (Assert $page) => $page->where(
                'permissions',
                fn ($permissions) => in_array('period:manage', collect($permissions)->all(), true) === $holds,
            ));
    })->with([
        'owner' => ['owner', true],
        'administrator' => ['admin', true],
        'training manager' => ['manager', true],
        'teacher' => ['teacher', false],
    ]);
});

describe('creating', function () {
    it('creates a period with a squished name and records it', function () {
        $this->actingAs($this->manager)
            ->post(periodsUrl($this->organization), periodForm(['name' => '  2027   Intake 1 ']))
            ->assertRedirect(periodsUrl($this->organization))
            ->assertInertiaFlash('toast.message', 'Period created.');

        $period = withinOrganization($this->organization, fn () => AcademicPeriod::query()->sole());
        $entry = auditEntries($this->organization, AuditAction::PeriodCreated)->sole();

        expect($period->name)->toBe('2027 Intake 1')
            ->and($period->starts_on->format('Y-m-d'))->toBe('2027-01-01')
            ->and($entry->actor_public_id)->toBe($this->manager->public_id)
            ->and($entry->subject_type)->toBe('period')
            ->and($entry->subject_public_id)->toBe($period->public_id)
            ->and($entry->subject_label)->toBe('2027 Intake 1')
            ->and($entry->changes)->toBe([
                'name' => ['from' => null, 'to' => '2027 Intake 1'],
                'starts_on' => ['from' => null, 'to' => '2027-01-01'],
                'ends_on' => ['from' => null, 'to' => '2027-06-30'],
                'grades_close_on' => ['from' => null, 'to' => '2027-07-15'],
            ]);
    });

    it('accepts one-day periods and overlapping periods', function () {
        period($this->organization, ['name' => 'Long', 'starts_on' => '2027-01-01', 'ends_on' => '2027-12-31', 'grades_close_on' => '2028-01-15']);

        $this->actingAs($this->admin)
            ->post(periodsUrl($this->organization), periodForm(['name' => 'Workshop', 'starts_on' => '2027-03-01', 'ends_on' => '2027-03-01', 'grades_close_on' => '2027-03-01']))
            ->assertSessionHasNoErrors();

        expect(periodNames($this->organization))->toBe(['Long', 'Workshop']);
    });

    it('refuses dates out of order with a field error and records nothing', function (array $form, string $field, string $message) {
        $this->actingAs($this->admin)
            ->post(periodsUrl($this->organization), periodForm($form))
            ->assertSessionHasErrors([$field => $message]);

        expect(periodNames($this->organization))->toBe([])
            ->and(auditEntries($this->organization, AuditAction::PeriodCreated))->toHaveCount(0);
    })->with([
        'end before start' => [['ends_on' => '2026-12-31'], 'ends_on', 'The end date cannot be before the start date.'],
        'grades close before end' => [['grades_close_on' => '2027-06-29'], 'grades_close_on', 'Grades cannot close before the period ends.'],
    ]);

    it('refuses missing or malformed values', function (array $form, string $field) {
        $this->actingAs($this->admin)
            ->post(periodsUrl($this->organization), periodForm($form))
            ->assertSessionHasErrors($field);

        expect(periodNames($this->organization))->toBe([]);
    })->with([
        'no name' => [['name' => '   '], 'name'],
        'long name' => [['name' => str_repeat('a', 121)], 'name'],
        'not a day' => [['starts_on' => '2027-02-30'], 'starts_on'],
        'not a date format' => [['ends_on' => '30/06/2027'], 'ends_on'],
        'no grade close' => [['grades_close_on' => ''], 'grades_close_on'],
    ]);

    it('refuses a name already used in the organization, ignoring case and spaces', function () {
        period($this->organization, ['name' => '2027 Intake 1']);

        $this->actingAs($this->admin)
            ->post(periodsUrl($this->organization), periodForm(['name' => ' 2027 intake 1 ']))
            ->assertSessionHasErrors(['name' => 'This organization already has a period with that name.']);

        expect(periodNames($this->organization))->toBe(['2027 Intake 1']);
    });

    it('allows the same name in another organization', function () {
        $other = Organization::factory()->create();
        period($other, ['name' => '2027 Intake 1']);

        $this->actingAs($this->admin)
            ->post(periodsUrl($this->organization), periodForm())
            ->assertSessionHasNoErrors();

        expect(periodNames($this->organization))->toBe(['2027 Intake 1'])
            ->and(periodNames($other))->toBe(['2027 Intake 1']);
    });
});

describe('editing and deleting', function () {
    it('lets a training manager move the end date and records only the change', function () {
        $period = period($this->organization, periodForm());

        $this->actingAs($this->manager)
            ->put(periodsUrl($this->organization, $period), periodForm(['ends_on' => '2027-07-10']))
            ->assertRedirect(periodsUrl($this->organization))
            ->assertInertiaFlash('toast.message', 'Period updated.');

        expect($period->fresh()->ends_on->format('Y-m-d'))->toBe('2027-07-10')
            ->and(auditEntries($this->organization, AuditAction::PeriodUpdated)->sole()->changes)
            ->toBe(['ends_on' => ['from' => '2027-06-30', 'to' => '2027-07-10']]);
    });

    it('records the grade close date change from 15 July to 31 July', function () {
        $period = period($this->organization, periodForm());

        $this->actingAs($this->admin)->put(periodsUrl($this->organization, $period), periodForm(['grades_close_on' => '2027-07-31']));

        $entry = auditEntries($this->organization, AuditAction::PeriodUpdated)->sole();

        expect($entry->actor_public_id)->toBe($this->admin->public_id)
            ->and($entry->subject_label)->toBe('2027 Intake 1')
            ->and($entry->changes)->toBe(['grades_close_on' => ['from' => '2027-07-15', 'to' => '2027-07-31']]);
    });

    it('keeps its own name, in another case, and records nothing for an unchanged save', function () {
        $period = period($this->organization, periodForm());

        $this->actingAs($this->admin)->put(periodsUrl($this->organization, $period), periodForm())->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->put(periodsUrl($this->organization, $period), periodForm(['name' => '2027 INTAKE 1']))->assertSessionHasNoErrors();

        expect($period->fresh()->name)->toBe('2027 INTAKE 1')
            ->and(auditEntries($this->organization, AuditAction::PeriodUpdated))->toHaveCount(1);
    });

    it('refuses renaming to another period\'s name', function () {
        period($this->organization, ['name' => 'Taken']);
        $period = period($this->organization, periodForm());

        $this->actingAs($this->admin)
            ->put(periodsUrl($this->organization, $period), periodForm(['name' => 'taken']))
            ->assertSessionHasErrors('name');

        expect($period->fresh()->name)->toBe('2027 Intake 1');
    });

    it('refuses an edit with dates out of order and records nothing', function () {
        $period = period($this->organization, periodForm());

        $this->actingAs($this->admin)
            ->put(periodsUrl($this->organization, $period), periodForm(['grades_close_on' => '2027-01-01']))
            ->assertSessionHasErrors('grades_close_on');

        expect($period->fresh()->grades_close_on->format('Y-m-d'))->toBe('2027-07-15')
            ->and(auditEntries($this->organization, AuditAction::PeriodUpdated))->toHaveCount(0);
    });

    it('lets an administrator delete a period and records the values removed', function () {
        $period = period($this->organization, periodForm());

        $this->actingAs($this->admin)
            ->delete(route('organization.periods.destroy', ['organization' => $this->organization, 'period' => $period]))
            ->assertRedirect(periodsUrl($this->organization))
            ->assertInertiaFlash('toast.message', 'Period deleted.');

        $entry = auditEntries($this->organization, AuditAction::PeriodDeleted)->sole();

        expect(periodNames($this->organization))->toBe([])
            ->and($entry->subject_public_id)->toBe($period->public_id)
            ->and($entry->changes)->toBe([
                'name' => ['from' => '2027 Intake 1', 'to' => null],
                'starts_on' => ['from' => '2027-01-01', 'to' => null],
                'ends_on' => ['from' => '2027-06-30', 'to' => null],
                'grades_close_on' => ['from' => '2027-07-15', 'to' => null],
            ]);
    });
});

describe('refusals', function () {
    it('refuses a teacher on every period route and changes nothing', function () {
        $period = period($this->organization, periodForm());
        $url = route('organization.periods.destroy', ['organization' => $this->organization, 'period' => $period]);

        $this->actingAs($this->teacher)->get(periodsUrl($this->organization))->assertForbidden();
        $this->actingAs($this->teacher)->post(periodsUrl($this->organization), periodForm(['name' => 'New']))->assertForbidden();
        $this->actingAs($this->teacher)->put($url, periodForm(['name' => 'Renamed']))->assertForbidden();
        $this->actingAs($this->teacher)->delete($url)->assertForbidden();

        expect(periodNames($this->organization))->toBe(['2027 Intake 1'])
            ->and(auditEntries($this->organization)->filter(fn ($entry) => str_starts_with($entry->action->value, 'period.')))->toHaveCount(0);
    });

    it('answers not found for another organization\'s period, whatever the person holds there', function (string $method) {
        $other = Organization::factory()->create();
        $foreign = period($other, periodForm());
        $other->addMember($this->admin, SystemRole::Owner);

        $this->actingAs($this->admin)
            ->call($method, route('organization.periods.update', ['organization' => $this->organization, 'period' => $foreign]), periodForm(['name' => 'Taken over']))
            ->assertNotFound();

        expect($foreign->fresh()->name)->toBe('2027 Intake 1');
    })->with(['PUT', 'DELETE']);

    it('sends guests to sign in', function () {
        $this->get(periodsUrl($this->organization))->assertRedirect(route('login'));
    });
});
