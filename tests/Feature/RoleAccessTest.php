<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    private function user(string $role): User
    {
        return (new User)->forceFill([
            'id' => match ($role) {
                'admin' => 1,
                'buyer' => 2,
                'reviewer' => 3,
            },
            'name' => ucfirst($role),
            'email' => $role.'@venscora.test',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_admin_is_redirected_to_account_administration(): void
    {
        $this->actingAs($this->user('admin'))
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.users'));
    }

    public function test_admin_cannot_open_buyer_or_reviewer_workspaces(): void
    {
        $this->actingAs($this->user('admin'))->get(route('suppliers.index'))->assertForbidden();
        $this->actingAs($this->user('admin'))->get(route('rounds.index'))->assertForbidden();
    }

    public function test_buyer_and_reviewer_cannot_open_admin_workspace(): void
    {
        $this->actingAs($this->user('buyer'))->get(route('admin.users'))->assertForbidden();
        $this->actingAs($this->user('reviewer'))->get(route('admin.users'))->assertForbidden();
    }

    public function test_navigation_exposes_only_routes_for_the_current_role(): void
    {
        Auth::guard()->setUser($this->user('admin'));
        $adminNavigation = view('layouts.app', ['errors' => new ViewErrorBag])->render();

        $this->assertStringContainsString(route('admin.users'), $adminNavigation);
        $this->assertStringNotContainsString(route('suppliers.index'), $adminNavigation);
        $this->assertStringNotContainsString(route('rounds.index'), $adminNavigation);

        Auth::guard()->setUser($this->user('buyer'));
        $buyerNavigation = view('layouts.app', ['errors' => new ViewErrorBag])->render();
        $this->assertStringContainsString(route('suppliers.index'), $buyerNavigation);
        $this->assertStringContainsString(route('rounds.index'), $buyerNavigation);
        $this->assertStringNotContainsString(route('admin.users'), $buyerNavigation);

        Auth::guard()->setUser($this->user('reviewer'));
        $reviewerNavigation = view('layouts.app', ['errors' => new ViewErrorBag])->render();
        $this->assertStringContainsString(route('suppliers.index'), $reviewerNavigation);
        $this->assertStringContainsString(route('rounds.index'), $reviewerNavigation);
        $this->assertStringNotContainsString(route('admin.users'), $reviewerNavigation);
    }

    public function test_forbidden_page_is_branded_and_links_to_the_dashboard(): void
    {
        Auth::guard()->setUser($this->user('admin'));

        $response = $this->get(route('suppliers.index'));

        $response->assertForbidden();
        $response->assertSee('You do not have access to this workspace');
        $response->assertSee('Back to authorized dashboard');
    }
}
