<?php

namespace App\Providers;

use App\Support\Tenancy\CurrentOrganization;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ForeignIdColumnDefinition;
use Illuminate\Support\ServiceProvider;

class TenancyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Scoped: a fresh, empty context for every request and every queued
        // job, so nothing carries over between them (TEN-07, TEN-09).
        $this->app->scoped(CurrentOrganization::class);
    }

    public function boot(): void
    {
        /*
         * $table->foreignForOrganization('branch_id', 'branches');
         *
         * Adds the column and a composite foreign key
         * (organization_id, branch_id) -> branches (organization_id, id), so
         * the database itself refuses a reference into another organization
         * (TEN-06). The table must already have organization_id.
         */
        Blueprint::macro('foreignForOrganization', function (string $column, string $parentTable, bool $nullable = false): ForeignIdColumnDefinition {
            /** @var Blueprint $this */
            $definition = $this->foreignId($column);

            if ($nullable) {
                $definition->nullable();
            }

            $this->foreign(['organization_id', $column])
                ->references(['organization_id', 'id'])
                ->on($parentTable)
                ->restrictOnDelete();

            return $definition;
        });
    }
}
