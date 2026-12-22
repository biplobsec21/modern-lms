<?php

declare(strict_types=1);

/*
 * The program pages and requests (CRS-03; openspec: programs).
 */

use App\Models\Organization;
use App\Models\Program;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Support.php';

beforeEach(function () {
    $this->withoutVite();

    [
        'organization' => $this->organization, 'manager' => $this->manager, 'teacher' => $this->teacher,
        'assessor' => $this->assessor, 'learner' => $this->learner,
    ] = curriculumOrganization();

    $this->basics = createCourse($this->teacher, $this->organization);
    $this->advanced = createCourse($this->teacher, $this->organization, ['title' => 'Advanced Welding', 'code' => 'WLD-201']);
    $this->program = createProgram($this->manager, $this->organization, [
        'electivesRequired' => 1, 'sequencing' => 'in_order',
        'courses' => programCourseList([[$this->basics, true], [$this->advanced, false]]),
        'outcomes' => [['id' => null, 'statement' => 'Weld to standard']],
    ]);
});

function programsUrl(Organization $organization, ?Program $program = null, string $page = 'show'): string
{
    return $program === null
        ? route('organization.programs.index', ['organization' => $organization])
        : route("organization.programs.{$page}", ['organization' => $organization, 'program' => $program]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function programForm(array $overrides = []): array
{
    return [
        'title' => 'Diploma in Fabrication', 'code' => 'DF-1', 'description' => null, 'sequencing' => 'any_order',
        'electives_required' => 0, 'owner' => '', 'outcomes' => [],
        'courses' => [['id' => test()->basics->public_id, 'required' => true]],
        ...$overrides,
    ];
}

function storedProgram(Organization $organization, string $code): ?Program
{
    return withinOrganization($organization, fn () => Program::query()->where('code', $code)->first());
}

it('lists the programs to anyone who may view courses', function (string $who, bool $canCreate) {
    $this->actingAs($this->{$who})
        ->get(programsUrl($this->organization))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('programs/index')
            ->where('programs.data', [[
                'id' => $this->program->public_id, 'code' => 'CW-1', 'title' => 'Certificate in Welding',
                'courses' => 2, 'owner' => 'Mina Manager', 'status' => 'Draft',
            ]])
            ->where('programs.meta.total', 1)
            ->where('filters', ['search' => ''])
            ->where('can', ['create' => $canCreate]));
})->with([
    'a manager' => ['manager', true],
    'a teacher' => ['teacher', false],
    'an assessor' => ['assessor', false],
]);

it('searches the list by title or code', function () {
    $this->actingAs($this->manager)
        ->get(route('organization.programs.index', ['organization' => $this->organization, 'search' => 'nothing like it']))
        ->assertInertia(fn (Assert $page) => $page->has('programs.data', 0)->where('filters.search', 'nothing like it'));

    $this->actingAs($this->manager)
        ->get(route('organization.programs.index', ['organization' => $this->organization, 'search' => 'cw-']))
        ->assertInertia(fn (Assert $page) => $page->has('programs.data', 1));
});

it('shows a program with its courses in order and its rules', function () {
    $this->actingAs($this->teacher)
        ->get(programsUrl($this->organization, $this->program))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('programs/show')
            ->where('program.code', 'CW-1')
            ->where('program.sequencing', ['value' => 'in_order', 'label' => 'In the listed order'])
            ->where('program.electivesRequired', 1)
            ->where('program.owner', ['id' => $this->manager->public_id, 'name' => 'Mina Manager'])
            ->where('program.outcomes.0.statement', 'Weld to standard')
            ->where('program.courses', [
                ['id' => $this->basics->public_id, 'code' => 'WLD-101', 'title' => 'Welding Basics', 'required' => true],
                ['id' => $this->advanced->public_id, 'code' => 'WLD-201', 'title' => 'Advanced Welding', 'required' => false],
            ])
            ->where('can', ['update' => false, 'delete' => false])
            ->has('program', 10));
});

it('lists on a course\'s page the programs that contain it', function () {
    $this->actingAs($this->teacher)
        ->get(route('organization.courses.show', ['organization' => $this->organization, 'course' => $this->basics]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('course.programs', [['id' => $this->program->public_id, 'code' => 'CW-1', 'title' => 'Certificate in Welding']]));
});

it('opens the create and edit forms for a manager with this organization\'s options', function () {
    $this->actingAs($this->manager)
        ->get(route('organization.programs.create', ['organization' => $this->organization]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('programs/create')
            ->where('options.owners', fn ($people) => collect($people)->pluck('name')->all() === ['Mina Manager', 'Olivia Owner'])
            ->where('options.courses', fn ($courses) => collect($courses)->pluck('code')->all() === ['WLD-101', 'WLD-201'])
            ->where('options.sequencings', [['value' => 'any_order', 'label' => 'In any order'], ['value' => 'in_order', 'label' => 'In the listed order']])
            ->has('options', 3));

    $this->actingAs($this->manager)
        ->get(programsUrl($this->organization, $this->program, 'edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('programs/edit')
            ->where('program.id', $this->program->public_id)
            ->has('options.courses', 2)
            ->where('can', ['delete' => true]));
});

it('creates and updates a program', function () {
    $this->actingAs($this->manager)
        ->post(route('organization.programs.store', ['organization' => $this->organization]), programForm())
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Program created.']);

    $program = storedProgram($this->organization, 'DF-1');

    expect($program?->owner_id)->toBe($this->manager->id);

    $this->actingAs($this->manager)
        ->put(programsUrl($this->organization, $program, 'update'), programForm([
            'sequencing' => 'in_order', 'electives_required' => 1,
            'courses' => [['id' => $this->advanced->public_id, 'required' => false], ['id' => $this->basics->public_id, 'required' => true]],
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(programsUrl($this->organization, $program))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Program updated.']);

    expect(programCourseCodes($this->organization, $program))->toBe(['WLD-201' => false, 'WLD-101' => true]);
});

it('puts each refusal on its field', function (array $overrides, string $field) {
    $overrides = array_map(fn ($value) => $value === ':repeat'
        ? [['id' => $this->basics->public_id, 'required' => true], ['id' => $this->basics->public_id, 'required' => false]]
        : $value, $overrides);

    $this->actingAs($this->manager)
        ->from(route('organization.programs.create', ['organization' => $this->organization]))
        ->post(route('organization.programs.store', ['organization' => $this->organization]), programForm($overrides))
        ->assertSessionHasErrors($field);

    expect(storedProgram($this->organization, 'DF-1'))->toBeNull();
})->with([
    'no title' => [['title' => ''], 'title'],
    'no course' => [['courses' => []], 'courses'],
    'the same course twice' => [['courses' => ':repeat'], 'courses'],
    'an unknown course' => [['courses' => [['id' => 'no-such-course', 'required' => true]]], 'courses.0.id'],
    'more electives than it has' => [['electives_required' => 1], 'electives_required'],
    'an unknown order' => [['sequencing' => 'backwards'], 'sequencing'],
    'an owner who cannot manage programs' => [['owner' => 'no-such-member'], 'owner'],
]);

it('puts a taken code on the code field', function () {
    $this->actingAs($this->manager)
        ->from(route('organization.programs.create', ['organization' => $this->organization]))
        ->post(route('organization.programs.store', ['organization' => $this->organization]), programForm(['code' => 'cw-1']))
        ->assertSessionHasErrors('code');
});

it('lets a teacher and an assessor view but not change', function (string $who) {
    $this->actingAs($this->{$who})->get(programsUrl($this->organization, $this->program))->assertOk();
    $this->actingAs($this->{$who})->get(programsUrl($this->organization, $this->program, 'edit'))->assertForbidden();
    $this->actingAs($this->{$who})->get(route('organization.programs.create', ['organization' => $this->organization]))->assertForbidden();
    $this->actingAs($this->{$who})->post(route('organization.programs.store', ['organization' => $this->organization]), programForm())->assertForbidden();
    $this->actingAs($this->{$who})->put(programsUrl($this->organization, $this->program, 'update'), programForm(['title' => 'Taken over']))->assertForbidden();
    $this->actingAs($this->{$who})->delete(programsUrl($this->organization, $this->program, 'destroy'))->assertForbidden();

    expect(storedProgram($this->organization, 'CW-1')?->title)->toBe('Certificate in Welding')
        ->and(storedProgram($this->organization, 'DF-1'))->toBeNull();
})->with(['teacher', 'assessor']);

it('refuses a learner on every program page', function () {
    $this->actingAs($this->learner)->get(programsUrl($this->organization))->assertForbidden();
    $this->actingAs($this->learner)->get(programsUrl($this->organization, $this->program))->assertForbidden();
});

it('deletes a program and keeps its courses', function () {
    $this->actingAs($this->manager)->delete(programsUrl($this->organization, $this->program, 'destroy'))
        ->assertRedirect(programsUrl($this->organization))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Program deleted.']);

    expect(storedProgram($this->organization, 'CW-1'))->toBeNull();

    $this->actingAs($this->teacher)
        ->get(route('organization.courses.show', ['organization' => $this->organization, 'course' => $this->basics]))
        ->assertInertia(fn (Assert $page) => $page->where('course.programs', []));
});

it('answers not found for another organization\'s program, and to an outsider', function () {
    ['organization' => $other, 'manager' => $otherManager] = curriculumOrganization('Elsewhere Institute');

    $this->actingAs($otherManager)->get(programsUrl($other, $this->program))->assertNotFound();
    $this->actingAs($otherManager)->put(programsUrl($other, $this->program, 'update'), programForm(['title' => 'Taken over']))->assertNotFound();
    $this->actingAs($otherManager)->delete(programsUrl($other, $this->program, 'destroy'))->assertNotFound();
    $this->actingAs($otherManager)->get(programsUrl($this->organization, $this->program))->assertNotFound();
    $this->actingAs(User::factory()->create())->get(programsUrl($this->organization, $this->program))->assertNotFound();

    expect(storedProgram($this->organization, 'CW-1')?->title)->toBe('Certificate in Welding');
});
