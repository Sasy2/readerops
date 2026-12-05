<?php

namespace Tests\Feature;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Tests\TestCase;

/**
 * Safety net for every endpoint added later: an /api route is public only if it is listed
 * here, and admin / distributor routes always carry their role check. Fails CI when a new
 * route forgets its middleware.
 */
class ApiRouteProtectionTest extends TestCase
{
    /**
     * The only /api routes anyone may call without signing in. api/sms/inbound is called by
     * the SMS provider, which has no Supabase login: it needs the shared secret instead (C-07,
     * tested in SmsOptOutTest).
     */
    private const PUBLIC_ROUTES = ['api/health', 'api/sms/inbound'];

    public function test_every_api_route_requires_sign_in_unless_listed_as_public(): void
    {
        $this->assertNotEmpty($this->apiRoutes(), 'No /api routes found: the check would prove nothing.');

        foreach ($this->apiRoutes() as $route) {
            if (in_array($route->uri(), self::PUBLIC_ROUTES, true)) {
                continue;
            }

            $this->assertContains('auth.supabase', $route->gatherMiddleware(), "/{$route->uri()} has no auth.supabase");
        }
    }

    public function test_admin_and_distributor_routes_carry_their_role(): void
    {
        $checked = 0;
        foreach ($this->apiRoutes() as $route) {
            foreach (['admin', 'distributor'] as $area) {
                if (str_starts_with($route->uri(), "api/$area/")) {
                    $this->assertContains("role:$area", $route->gatherMiddleware(), "/{$route->uri()} has no role:$area");
                    $checked++;
                }
            }
        }

        if ($checked === 0) {
            // Starts checking by itself once routes/api/admin.php or distributor.php has a route.
            $this->markTestSkipped('No admin or distributor endpoints yet; the group wiring is checked below.');
        }
    }

    public function test_the_route_groups_wrap_their_files_with_sign_in_and_role(): void
    {
        $source = file_get_contents(base_path('routes/api.php'));

        $this->assertMatchesRegularExpression("/prefix\('admin'\).*middleware\('role:admin'\).*routes\/api\/admin\.php/s", $source);
        $this->assertMatchesRegularExpression("/prefix\('distributor'\).*middleware\('role:distributor'\).*routes\/api\/distributor\.php/s", $source);
        $this->assertMatchesRegularExpression("/middleware\('auth\.supabase'\)->group/", $source);
    }

    /**
     * @return list<Route>
     */
    private function apiRoutes(): array
    {
        return array_values(array_filter(
            Router::getRoutes()->getRoutes(),
            fn (Route $route): bool => str_starts_with($route->uri(), 'api/'),
        ));
    }
}
