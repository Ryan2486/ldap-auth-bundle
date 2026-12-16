<?php

declare(strict_types=1);

namespace LdapAuthBundle\Tests\Security;

use LdapAuthBundle\Security\LdapAuthenticator;
use LdapAuthBundle\Service\LdapProviderInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class LdapAuthenticatorTest extends TestCase
{
    public function testRedirectsToTheTargetPathOnlyOnce(): void
    {
        $authenticator = new LdapAuthenticator(
            $this->createStub(LdapProviderInterface::class),
            $this->createStub(UrlGeneratorInterface::class),
            $this->createStub(CsrfTokenManagerInterface::class),
            defaultTargetPath: '/home',
        );
        $session = new Session(new MockArraySessionStorage());
        $session->set('_security.main.target_path', '/admin/users');
        $request = new Request();
        $request->setSession($session);
        $token = $this->createStub(TokenInterface::class);

        $first = $authenticator->onAuthenticationSuccess($request, $token, 'main');
        $second = $authenticator->onAuthenticationSuccess($request, $token, 'main');

        $this->assertInstanceOf(RedirectResponse::class, $first);
        $this->assertSame('/admin/users', $first->getTargetUrl());
        $this->assertInstanceOf(RedirectResponse::class, $second);
        $this->assertSame('/home', $second->getTargetUrl());
    }
}
