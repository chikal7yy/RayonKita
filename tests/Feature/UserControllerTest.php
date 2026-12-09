<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    public function test_login_form_posts_to_the_authentication_route(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('action="'.route('login.authenticate').'"', false);
    }

    public function test_authenticated_user_visiting_root_is_redirected_to_dashboard(): void
    {
        $user = new User;
        $user->role = User::ROLE_PS;

        $response = $this->actingAs($user)->get('/');

        $response->assertRedirect(route('dashboard'));
    }

    public function test_login_endpoint_validates_required_credentials(): void
    {
        $response = $this->withSession(['_token' => 'test-token'])
            ->post(route('login.authenticate'), ['_token' => 'test-token']);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['email', 'password']);
    }
}
