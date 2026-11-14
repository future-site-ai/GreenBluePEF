<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AccessControlTest extends WebTestCase
{
    use DatabaseTrait;

    public static function setUpBeforeClass(): void
    {
        self::buildDatabase(self::bootKernel(), demo: true);
        self::ensureKernelShutdown();
    }

    public function testPublicPagesLoad(): void
    {
        $client = self::createClient();
        foreach (['/', '/en/login', '/en/register', '/en/privacy', '/en/reset-password'] as $url) {
            $client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }
    }

    public function testAnonymousIsSentToLoginForAdminAndUserPages(): void
    {
        $client = self::createClient();
        foreach (['/en/admin/', '/en/admin/user/', '/en/user/dashboard'] as $url) {
            $client->request('GET', $url);
            self::assertResponseRedirects('/en/login', null, $url);
        }
    }

    /** Any other locale prefix must not reach the controllers (it used to bypass access_control). */
    public function testUnknownLocalePrefixIsNotFound(): void
    {
        $client = self::createClient();
        foreach (['/nl/admin/user/', '/xx/admin/study/', '/fr/user/dashboard'] as $url) {
            $client->request('GET', $url);
            self::assertResponseStatusCodeSame(404, $url);
        }
    }

    /** The old unauthenticated "login with Google" endpoint must not exist. */
    public function testNoUnverifiedSocialLoginEndpoint(): void
    {
        $client = self::createClient();
        $client->request('POST', '/cp/login_google', ['email' => 'admin@example.org']);
        self::assertResponseStatusCodeSame(404);
        $client->request('GET', '/en/admin/');
        self::assertResponseRedirects('/en/login');
    }

    public function testUserCannotOpenAdminPages(): void
    {
        $client = self::createClient();
        $user = self::getContainer()->get(EntityManagerInterface::class)->getRepository(User::class)->findOneBy(['email' => 'user@example.org']);
        $client->loginUser($user);

        $client->request('GET', '/en/user/dashboard');
        self::assertResponseIsSuccessful();
        $client->request('GET', '/en/admin/emission-factor/');
        self::assertResponseStatusCodeSame(403);
    }

    public function testAdminCanExportFactors(): void
    {
        $client = self::createClient();
        $admin = self::getContainer()->get(EntityManagerInterface::class)->getRepository(User::class)->findOneBy(['email' => 'admin@example.org']);
        $client->loginUser($admin);

        $client->request('GET', '/en/admin/emission-factor/');
        self::assertResponseIsSuccessful();
        $client->request('GET', '/en/admin/emission-factor/export.csv');
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'text/csv; charset=utf-8');
    }
}
