<?php

use App\Filters\RoleFilter;
use App\Filters\SecurityHeadersFilter;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use Config\Filters;
use Config\Session;

/**
 * @internal
 */
final class SecurityHardeningTest extends CIUnitTestCase
{
    public function testRoleFilterBlocksAdminOnOwnerOnlyRoute(): void
    {
        session()->set('user', [
            'id'       => 2,
            'name'     => 'ADMIN RAJASEWA',
            'username' => 'admin',
            'role'     => 'admin',
        ]);

        $filter  = new RoleFilter();
        $request = new IncomingRequest(new App(), new URI('http://localhost:8080/barang/delete/1'), null, new UserAgent());

        $result = $filter->before($request, ['owner']);

        $this->assertInstanceOf(RedirectResponse::class, $result);
        session()->remove('user');
    }

    public function testRoleFilterAllowsOwnerOnOwnerOnlyRoute(): void
    {
        session()->set('user', [
            'id'       => 1,
            'name'     => 'AHYAR',
            'username' => 'ahyar',
            'role'     => 'owner',
        ]);

        $filter  = new RoleFilter();
        $request = new IncomingRequest(new App(), new URI('http://localhost:8080/barang/delete/1'), null, new UserAgent());

        $result = $filter->before($request, ['owner']);

        $this->assertNull($result);
        session()->remove('user');
    }

    public function testSecurityHeadersFilterSetsNoIndexHeader(): void
    {
        $filter   = new SecurityHeadersFilter();
        $request  = new IncomingRequest(new App(), new URI('http://localhost:8080/dashboard'), null, new UserAgent());
        $response = new Response(new App());

        $filtered = $filter->after($request, $response);

        $this->assertSame('noindex, nofollow', $filtered->getHeaderLine('X-Robots-Tag'));
        $this->assertSame('camera=(), microphone=(), geolocation=()', $filtered->getHeaderLine('Permissions-Policy'));
    }

    public function testSessionRegenerateDestroyEnabled(): void
    {
        $sessionConfig = new Session();

        $this->assertTrue($sessionConfig->regenerateDestroy);
    }

    public function testAllowedHostnamesIncludesRailwayProductionHost(): void
    {
        $appConfig = new App();

        $this->assertContains('manajemenrajasewa-production.up.railway.app', $appConfig->allowedHostnames);
        $this->assertNotContains('evil.example.com', $appConfig->allowedHostnames);
    }

    public function testFiltersAliasContainsRoleFilter(): void
    {
        $filters = new Filters();

        $this->assertArrayHasKey('role', $filters->aliases);
        $this->assertSame(RoleFilter::class, $filters->aliases['role']);
    }

    public function testRobotsTxtDisallowsAllCrawlers(): void
    {
        $content = trim((string) file_get_contents(FCPATH . 'robots.txt'));

        $this->assertStringContainsString('Disallow: /', $content);
    }

    public function testValidationRejectsOutOfRangeQuantity(): void
    {
        $validation = service('validation');
        $rules      = ['jumlah' => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[100000]'];

        $this->assertFalse($validation->reset()->setRules($rules)->run(['jumlah' => '9999999999']));
        $this->assertFalse($validation->reset()->setRules($rules)->run(['jumlah' => '0']));
        $this->assertTrue($validation->reset()->setRules($rules)->run(['jumlah' => '5']));
    }
}
