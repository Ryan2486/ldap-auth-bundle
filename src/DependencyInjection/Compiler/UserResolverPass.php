<?php

declare(strict_types=1);

namespace LdapAuthBundle\DependencyInjection\Compiler;

use LdapAuthBundle\Security\DefaultLdapUserResolver;
use LdapAuthBundle\Security\LdapUserResolverInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;

/**
 * Chooses the service behind LdapUserResolverInterface, in this order:
 * an alias defined by the application, the "ldap_auth.user_resolver" option,
 * the only application service that implements the interface, DefaultLdapUserResolver.
 */
final class UserResolverPass implements CompilerPassInterface
{
    public const TAG = 'ldap_auth.user_resolver';
    public const CONFIGURED_ID_PARAMETER = 'ldap_auth.user_resolver';

    public function process(ContainerBuilder $container): void
    {
        $configuredId = $container->hasParameter(self::CONFIGURED_ID_PARAMETER)
            ? $container->getParameter(self::CONFIGURED_ID_PARAMETER)
            : null;
        $container->getParameterBag()->remove(self::CONFIGURED_ID_PARAMETER);

        if ($container->hasAlias(LdapUserResolverInterface::class)) {
            return;
        }

        if (\is_string($configuredId)) {
            if (!$container->has($configuredId)) {
                throw new InvalidArgumentException(\sprintf('"ldap_auth.user_resolver" is set to "%s", but no service has this id. Create a class that implements "%s" with this name, or remove the option to use the default resolver.', $configuredId, LdapUserResolverInterface::class));
            }

            $container->setAlias(LdapUserResolverInterface::class, $configuredId);

            return;
        }

        $candidates = [];
        foreach ($container->findTaggedServiceIds(self::TAG) as $id => $tags) {
            $definition = $container->getDefinition($id);
            if (!$definition->isAbstract() && DefaultLdapUserResolver::class !== $definition->getClass()) {
                $candidates[] = $id;
            }
        }

        if (\count($candidates) > 1) {
            throw new InvalidArgumentException(\sprintf('Several services implement "%s": "%s". Set "ldap_auth.user_resolver" to the one the bundle must use.', LdapUserResolverInterface::class, implode('", "', $candidates)));
        }

        $container->setAlias(LdapUserResolverInterface::class, $candidates[0] ?? DefaultLdapUserResolver::class);
    }
}
