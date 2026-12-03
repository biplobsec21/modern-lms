<?php

declare(strict_types=1);

namespace App\Actions\Teams;

use App\Domain\Teams\InvalidTeamName;
use App\Domain\Teams\TeamNaming;
use App\Events\Teams\TeamRenamed;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RenameTeam
{
    public function __construct(private readonly TeamNaming $naming) {}

    /**
     * Rename a team on behalf of the given user.
     *
     * The caller authorizes the actor; this action enforces the business rule.
     *
     * @throws InvalidTeamName
     */
    public function handle(User $actor, Team $team, string $name): Team
    {
        $name = $this->naming->normalize($name);

        $this->naming->assertAcceptable($name);

        return DB::transaction(function () use ($actor, $team, $name) {
            $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ($team->name === $name) {
                return $team;
            }

            $previousName = $team->name;
            $previousSlug = $team->slug;

            $team->update(['name' => $name]);

            TeamRenamed::dispatch(
                $team->id,
                $actor->id,
                $previousName,
                $team->name,
                $previousSlug,
                $team->slug,
            );

            return $team;
        });
    }
}
