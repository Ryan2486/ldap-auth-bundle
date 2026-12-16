<?php

declare(strict_types=1);

namespace LdapAuthBundle\Tests\DependencyInjection;

use LdapAuthBundle\DependencyInjection\Compiler\UserResolverPass;
use LdapAuthBundle\DependencyInjection\LdapAuthExtension;
use LdapAuthBundle\Security\DefaultLdapUserResolver;
use LdapAuthBundle\Security\LdapUserResolverInterface;
use LdapAuthBundle\Tests\Fixtures\AnotherUserResolver;
use LdapAuthBundle\Tests\Fixtures\AppUserResolver;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;

final class LdapAuthExtensionTest extends TestCase
{
    public function testLoadsWithoutConfiguration(): void
    {
        $container = $this->load([]);

        $this->assertSame('%env(LDAP_DSN)%', $container->getParameter('ldap_auth.connection.dsn'));
        $this->assertSame('%env(LDAP_DN)%', $container->getParameter('ldap_auth.base_dn'));
        $this->assertSame('%env(bool:LDAP_MOCK)%', $container->getParameter('ldap_auth.mock'));
        $this->assertSame('', $container->getParameterBag()->all()['env(LDAP_DN)']);
        $this->assertSame('false', $container->getParameterBag()->all()['env(LDAP_MOCK)']);
    }

    public function testKeepsEnvDefaultsDefinedByTheApplication(): void
    {
        $container = new ContainerBuilder();
        $container->setParameter('env(LDAP_MOCK)', 'true');

        (new LdapAuthExtension())->load([], $container);

        $this->assertSame('true', $container->getParameterBag()->all()['env(LDAP_MOCK)']);
    }

    public function testUsesDefaultResolverWhenTheApplicationHasNone(): void
    {
        $container = $this->compile([]);

        $this->assertSame(DefaultLdapUserResolver::class, (string) $container->getAlias(LdapUserResolverInterface::class));
    }

    public function testDetectsTheResolverOfTheApplication(): void
    {
        $container = $this->compile([], [AppUserResolver::class]);

        $this->assertSame(AppUserResolver::class, (string) $container->getAlias(LdapUserResolverInterface::class));
    }

    public function testRequiresAChoiceWhenTheApplicationHasSeveralResolvers(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Set "ldap_auth.user_resolver"');

        $this->compile([], [AppUserResolver::class, AnotherUserResolver::class]);
    }

    public function testUsesTheConfiguredResolver(): void
    {
        $container = $this->compile(
            ['user_resolver' => AnotherUserResolver::class],
            [AppUserResolver::class, AnotherUserResolver::class],
        );

        $this->assertSame(AnotherUserResolver::class, (string) $container->getAlias(LdapUserResolverInterface::class));
    }

    public function testRejectsAConfiguredResolverThatDoesNotExist(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('"ldap_auth.user_resolver" is set to "App\Security\LdapUserResolver", but no service has this id.');

        $this->compile(['user_resolver' => 'App\Security\LdapUserResolver']);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function load(array $config): ContainerBuilder
    {
        $container = new ContainerBuilder();
        (new LdapAuthExtension())->load([$config], $container);

        return $container;
    }

    /**
     * @param array<string, mixed> $config
     * @param list<class-string>   $appResolvers
     */
    private function compile(array $config, array $appResolvers = []): ContainerBuilder
    {
        $container = $this->load($config);

        foreach ($appResolvers as $class) {
            $container->register($class, $class)->setAutoconfigured(true);
        }

        // Only the passes that apply autoconfiguration and UserResolverPass run: the other
        // bundle services need FrameworkBundle and SecurityBundle services to be autowired.
        $container->addCompilerPass(new UserResolverPass());
        $container->getCompilerPassConfig()->setOptimizationPasses([]);
        $container->getCompilerPassConfig()->setRemovingPasses([]);
        $container->getCompilerPassConfig()->setAfterRemovingPasses([]);
        $container->compile();

        return $container;
    }
}
