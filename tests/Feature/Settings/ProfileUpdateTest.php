<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed()
    {
        $user = User::factory()->inOrganization()->create();

        $response = $this
            ->actingAs($user)
            ->get(route('profile.edit'));

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated()
    {
        $user = User::factory()->inOrganization()->create();

        $response = $this
            ->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_is_stored_in_lowercase()
    {
        $user = User::factory()->inOrganization()->create();

        $this
            ->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Test User',
                'email' => 'Test@Example.com',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('test@example.com', $user->refresh()->email);
    }

    public function test_profile_can_be_updated_without_an_email()
    {
        $user = User::factory()->inOrganization()->withoutEmail()->create();

        $this
            ->actingAs($user)
            ->patch(route('profile.update'), ['name' => 'No Email'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $user->refresh();

        $this->assertSame('No Email', $user->name);
        $this->assertNull($user->email);
    }

    public function test_an_empty_email_removes_the_email_address()
    {
        $user = User::factory()->inOrganization()->create();

        $this
            ->actingAs($user)
            ->patch(route('profile.update'), ['name' => $user->name, 'email' => ''])
            ->assertSessionHasNoErrors();

        $this->assertNull($user->refresh()->email);
    }

    public function test_an_absent_email_leaves_the_email_address_unchanged()
    {
        $user = User::factory()->inOrganization()->create(['email' => 'kept@example.com']);

        $this
            ->actingAs($user)
            ->patch(route('profile.update'), ['name' => 'Renamed'])
            ->assertSessionHasNoErrors();

        $this->assertSame('kept@example.com', $user->refresh()->email);
    }

    public function test_two_users_may_both_have_no_email()
    {
        User::factory()->inOrganization()->withoutEmail()->create();
        $user = User::factory()->inOrganization()->create();

        $this
            ->actingAs($user)
            ->patch(route('profile.update'), ['name' => $user->name, 'email' => null])
            ->assertSessionHasNoErrors();

        $this->assertNull($user->refresh()->email);
    }

    public function test_mobile_number_cannot_be_changed_from_the_profile()
    {
        $user = User::factory()->inOrganization()->create(['mobile' => '+8801712345678']);

        $this
            ->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'mobile' => '01812345678',
                'mobile_verified_at' => null,
                'must_change_password' => true,
            ])
            ->assertSessionHasNoErrors();

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('+8801712345678', $user->mobile);
        $this->assertNotNull($user->mobile_verified_at);
        $this->assertFalse($user->must_change_password);
    }

    public function test_profile_page_shares_the_mobile_number_and_no_secrets()
    {
        $user = User::factory()->inOrganization()->withTwoFactor()->create(['mobile' => '+8801712345678']);

        $this
            ->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/profile')
                ->where('mustVerifyEmail', false)
                ->where('auth.user', fn ($shared) => array_keys(collect($shared)->all()) === [
                    'publicId', 'name', 'mobile', 'email', 'email_verified_at', 'mobile_verified_at',
                    'must_change_password', 'two_factor_enabled', 'platformRole', 'created_at', 'updated_at',
                ])
                ->where('auth.user.mobile', '+8801712345678')
                ->where('auth.user.email', $user->email)
                ->where('auth.user.must_change_password', false)
                ->where('auth.user.two_factor_enabled', true)
                ->where('auth.user.platformRole', null),
            );
    }

    public function test_email_must_be_unique_regardless_of_case()
    {
        User::factory()->inOrganization()->create(['email' => 'taken@example.com']);

        $user = User::factory()->inOrganization()->create();

        $response = $this
            ->actingAs($user)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name' => 'Test User',
                'email' => 'Taken@Example.com',
            ]);

        $response
            ->assertSessionHasErrors('email')
            ->assertRedirect(route('profile.edit'));
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged()
    {
        $user = User::factory()->inOrganization()->create();

        $response = $this
            ->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account()
    {
        $user = User::factory()->inOrganization()->create();

        $response = $this
            ->actingAs($user)
            ->delete(route('profile.destroy'), [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account()
    {
        $user = User::factory()->inOrganization()->create();

        $response = $this
            ->actingAs($user)
            ->from(route('profile.edit'))
            ->delete(route('profile.destroy'), [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect(route('profile.edit'));

        $this->assertNotNull($user->fresh());
    }
}
