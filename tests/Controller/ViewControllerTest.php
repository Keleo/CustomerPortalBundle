<?php

/*
 * This file is part of the "Customer-Portal plugin" for Kimai.
 *
 * For the full copyright and license information, please view the LICENSE file
 * that was distributed with this source code.
 */

namespace KimaiPlugin\CustomerPortalBundle\Tests;

namespace KimaiPlugin\CustomerPortalBundle\Tests\Controller;

use App\Tests\Plugin\PluginControllerBaseTestCase;
use KimaiPlugin\CustomerPortalBundle\Controller\ViewController;
use KimaiPlugin\CustomerPortalBundle\Tests\PortalTestTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpKernel\HttpKernelBrowser;

/**
 * All routes are public: the access is protected by the share key and an optional password.
 */
#[CoversClass(ViewController::class)]
#[Group('integration')]
class ViewControllerTest extends PluginControllerBaseTestCase
{
    use PortalTestTrait;

    private const PASSWORD_FIELD = 'input[name="spt-password"]';

    private function assertHasPasswordForm(HttpKernelBrowser $client): void
    {
        $this->assertSuccessResponse($client);
        self::assertCount(1, $client->getCrawler()->filter(self::PASSWORD_FIELD));
    }

    private function assertHasNoPasswordForm(HttpKernelBrowser $client): void
    {
        $this->assertSuccessResponse($client);
        self::assertCount(0, $client->getCrawler()->filter(self::PASSWORD_FIELD));
    }

    /**
     * @return iterable<array{0: string}>
     */
    public static function getUrls(): iterable
    {
        yield ['/auth/customer-portal/unknown'];
        yield ['/auth/customer-portal/unknown/p/1'];
        yield ['/auth/shared-project-timesheets/1/unknown'];
        yield ['/auth/shared-project-timesheets/customer/1/unknown'];
        yield ['/auth/shared-project-timesheets/customer/1/unknown/project/1'];
    }

    #[DataProvider('getUrls')]
    public function testUnknownShareKey(string $url): void
    {
        $client = self::createClient();
        $this->createCustomerPortal();

        $this->request($client, $url);
        $this->assertRouteNotFound($client);
    }

    /**
     * @return iterable<array{0: string}>
     */
    public static function getCustomerUrls(): iterable
    {
        yield ['/auth/customer-portal/%s'];
        yield ['/auth/customer-portal/%s/p/1'];
        yield ['/auth/shared-project-timesheets/1/%s'];
        yield ['/auth/shared-project-timesheets/customer/1/%s/project/1'];
    }

    #[DataProvider('getCustomerUrls')]
    public function testCustomerPortal(string $url): void
    {
        $client = self::createClient();
        $portal = $this->createCustomerPortal();

        $this->request($client, \sprintf($url, $portal->getShareKey()));
        $this->assertHasNoPasswordForm($client);
    }

    #[DataProvider('getCustomerUrls')]
    public function testCustomerPortalWithPassword(string $url): void
    {
        $client = self::createClient();
        $portal = $this->createCustomerPortal('my-secret');
        $url = \sprintf($url, $portal->getShareKey());

        $this->request($client, $url);
        $this->assertHasPasswordForm($client);

        $this->request($client, $url, 'POST', ['spt-password' => 'wrong']);
        $this->assertHasPasswordForm($client);

        $this->request($client, $url, 'POST', ['spt-password' => 'my-secret']);
        $this->assertHasNoPasswordForm($client);

        // access is stored in the session
        $this->request($client, $url);
        $this->assertHasNoPasswordForm($client);
    }

    public function testProjectPortal(): void
    {
        $client = self::createClient();
        $portal = $this->createProjectPortal();

        foreach (['/auth/customer-portal/%s', '/auth/shared-project-timesheets/1/%s'] as $url) {
            $this->request($client, \sprintf($url, $portal->getShareKey()));
            $this->assertHasNoPasswordForm($client);
        }
    }

    public function testLegacyCustomerUrlRedirects(): void
    {
        $client = self::createClient();
        $portal = $this->createCustomerPortal('my-secret');

        $this->request($client, '/auth/shared-project-timesheets/customer/1/' . $portal->getShareKey());
        $this->assertIsRedirect($client, $this->createUrl('/auth/customer-portal/' . $portal->getShareKey()));
    }

    /**
     * @return iterable<array{0: string}>
     */
    public static function getProjectUrls(): iterable
    {
        yield ['/auth/customer-portal/%s/p/%s'];
        yield ['/auth/shared-project-timesheets/customer/1/%s/project/%s'];
    }

    #[DataProvider('getProjectUrls')]
    public function testProjectOfOtherCustomerIsDenied(string $url): void
    {
        $client = self::createClient();
        $portal = $this->createCustomerPortal();
        $project = $this->createForeignProject();

        $this->request($client, \sprintf($url, $portal->getShareKey(), $project->getId()));

        self::assertFalse($client->getResponse()->isSuccessful());
        self::assertStringNotContainsString('Secret project', (string) $client->getResponse()->getContent());
    }

    #[DataProvider('getProjectUrls')]
    public function testProjectPortalDoesNotGiveAccessToOtherProjects(string $url): void
    {
        $client = self::createClient();
        $portal = $this->createProjectPortal();
        $project = $this->createForeignProject();

        $this->request($client, \sprintf($url, $portal->getShareKey(), $project->getId()));

        self::assertFalse($client->getResponse()->isSuccessful());
        self::assertStringNotContainsString('Secret project', (string) $client->getResponse()->getContent());
    }
}
