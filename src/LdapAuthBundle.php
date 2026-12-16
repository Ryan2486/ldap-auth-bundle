<?php

declare(strict_types=1);

namespace LdapAuthBundle;

use LdapAuthBundle\DependencyInjection\Compiler\UserResolverPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class LdapAuthBundle extends Bundle
{
    public function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new UserResolverPass());
    }

    public function getPath(): string
    {
        return \dirname(__DIR__);
    }
}
