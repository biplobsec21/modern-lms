<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Actions\Features\SetPlatformFeature;
use App\Data\PlatformFeatureRow;
use App\Enums\Feature;
use App\Http\Controllers\Controller;
use App\Http\Requests\Features\UpdatePlatformFeatureRequest;
use App\Models\User;
use App\Support\Features\Features;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The platform console's features page (ORG-11; openspec: feature-flags,
 * "Platform features page"): the default and lock of every optional module,
 * for platform administrators only. {feature} is a catalogue key; an unknown
 * key is "not found".
 */
class FeatureController extends Controller
{
    public function index(Features $features): Response
    {
        return Inertia::render('platform/features/index', [
            // Not "features": that name is the shared prop of enabled keys.
            'flags' => PlatformFeatureRow::all($features),
        ]);
    }

    public function update(UpdatePlatformFeatureRequest $request, Feature $feature, SetPlatformFeature $setFeature): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $setFeature->handle($user, $feature, $request->boolean('enabled'), $request->boolean('locked'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':feature updated.', ['feature' => __($feature->label())])]);

        return to_route('platform.features.index');
    }
}
