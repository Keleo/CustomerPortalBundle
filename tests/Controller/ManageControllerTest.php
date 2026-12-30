<?php

/*
 * This file is part of the "Customer-Portal plugin" for Kimai.
 *
 * For the full copyright and license information, please view the LICENSE file
 * that was distributed with this source code.
 */

namespace KimaiPlugin\CustomerPortalBundle\Tests;

namespace KimaiPlugin\CustomerPortalBundle\Tests\Controller;

use App\DataFixtures\UserFixtures;
use App\Entity\User;
use App\Tests\Plugin\PluginControllerBaseTestCase;
use KimaiPlugin\CustomerPortalBundle\Controller\ManageController;
use KimaiPlugin\CustomerPortalBundle\Entity\SharedProjectTimesheet;
use KimaiPlugin\CustomerPortalBundle\Tests\PortalTestTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[CoversClass(ManageController::class)]
#[Group('integration')]
class ManageControllerTest extends PluginControllerBaseTestCase
{
    use PortalTestTrait;

    private function getUrl(SharedProjectTimesheet $portal, string $suffix = ''): string
    {
        return \sprintf('/customer-portal/%s/%s%s', $portal->getId(), $portal->getShareKey(), $suffix);
    }

    /**
     * @return iterable<array{0: string}>
     */
    public static function getUrls(): iterable
    {
        yield ['/customer-portal'];
        yield ['/customer-portal/create'];
        yield ['/customer-portal/create?type=customer'];
        yield ['/customer-portal/1/abcdef'];
        yield ['/customer-portal/1/abcdef/remove'];
    }

    #[DataProvider('getUrls')]
    public function testIsSecure(string $url): void
    {
        $this->assertUrlIsSecured($url);
    }

    public function testIsSecureForRole(): void
    {
        $client = $this->getClientForAuthenticatedUser(User::ROLE_USER);
        $portal = $this->createCustomerPortal();

        $urls = [
            '/customer-portal',
            '/customer-portal/create?type=customer',
            $this->getUrl($portal),
            $this->getUrl($portal, '/remove'),
        ];
        foreach ($urls as $url) {
            $this->request($client, $url);
            $this->assertAccessDenied($client);
        }

        self::assertSame(1, $this->countPortals());
    }

    public function testIndexAction(): void
    {
        $client = $this->getClientForAuthenticatedUser(User::ROLE_SUPER_ADMIN);
        $portal = $this->createCustomerPortal();

        $this->assertAccessIsGranted($client, '/customer-portal');
        self::assertStringContainsString((string) $portal->getShareKey(), (string) $client->getResponse()->getContent());
    }

    public function testCreateActionWithoutType(): void
    {
        $client = $this->getClientForAuthenticatedUser(User::ROLE_SUPER_ADMIN);
        $this->request($client, '/customer-portal/create');

        $this->assertIsRedirect($client, $this->createUrl('/customer-portal'));
    }

    /**
     * @return iterable<array{0: string}>
     */
    public static function getTypes(): iterable
    {
        yield [SharedProjectTimesheet::TYPE_CUSTOMER];
        yield [SharedProjectTimesheet::TYPE_PROJECT];
    }

    #[DataProvider('getTypes')]
    public function testCreateAction(string $type): void
    {
        $client = $this->getClientForAuthenticatedUser(User::ROLE_SUPER_ADMIN);
        $this->assertAccessIsGranted($client, '/customer-portal/create?type=' . $type);

        $form = $client->getCrawler()->filter('form[method=post]')->form();
        $client->submit($form, [
            $form->getName() => [
                $type => 1,
                'password' => 'my-secret',
            ]
        ]);
        $this->assertIsRedirect($client, $this->createUrl('/customer-portal'));

        $portals = $this->getEntityManager()->getRepository(SharedProjectTimesheet::class)->findAll();
        self::assertCount(1, $portals);
        self::assertSame($type, $portals[0]->getType());
        self::assertNotNull($portals[0]->getShareKey());
        self::assertNotNull($portals[0]->getPassword());
        self::assertNotSame('my-secret', $portals[0]->getPassword());
    }

    public function testUpdateAction(): void
    {
        $client = $this->getClientForAuthenticatedUser(User::ROLE_SUPER_ADMIN);
        $portal = $this->createCustomerPortal('my-secret');
        $password = $portal->getPassword();
        self::assertFalse($portal->isEntryUserVisible());
        $this->assertAccessIsGranted($client, $this->getUrl($portal));

        // the password hash is never rendered
        self::assertStringNotContainsString((string) $password, (string) $client->getResponse()->getContent());

        $form = $client->getCrawler()->filter('form[method=post]')->form();
        $client->submit($form, [
            $form->getName() => ['tableOptions' => ['entryUserVisible' => true]]
        ]);
        $this->assertIsRedirect($client, $this->createUrl('/customer-portal'));

        $this->getEntityManager()->clear();
        $portal = $this->getEntityManager()->find(SharedProjectTimesheet::class, $portal->getId());
        self::assertInstanceOf(SharedProjectTimesheet::class, $portal);
        self::assertTrue($portal->isEntryUserVisible());
        self::assertSame($password, $portal->getPassword());
    }

    public function testWrongShareKey(): void
    {
        $client = $this->getClientForAuthenticatedUser(User::ROLE_SUPER_ADMIN);
        $portal = $this->createProjectPortal();

        foreach (['', '/remove'] as $suffix) {
            $this->request($client, '/customer-portal/' . $portal->getId() . '/wrong' . $suffix);
            $this->assertRouteNotFound($client);
        }

        self::assertSame(1, $this->countPortals());
    }

    public function testRemoveAction(): void
    {
        $client = $this->getClientForAuthenticatedUser(User::ROLE_SUPER_ADMIN);
        $portal = $this->createCustomerPortal();

        $this->assertAccessIsGranted($client, '/customer-portal');
        $link = $client->getCrawler()->filter('a[href*="/remove"]')->attr('href');
        self::assertIsString($link);
        self::assertStringStartsWith($this->createUrl($this->getUrl($portal, '/remove')), $link);

        $this->request($client, $link);
        $this->assertIsRedirect($client, $this->createUrl('/customer-portal'));
        self::assertSame(0, $this->countPortals());
    }

    public function testRemoveActionRequiresFullAuthentication(): void
    {
        $client = $this->getClientWithRememberedSession(UserFixtures::USERNAME_SUPER_ADMIN);
        $portal = $this->createCustomerPortal();

        $this->assertPageRequiresFullAuthentication($client, $this->getUrl($portal, '/remove'));
        self::assertSame(1, $this->countPortals());
    }
}
