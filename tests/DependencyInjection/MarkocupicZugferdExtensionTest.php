<?php

declare(strict_types=1);

/*
 * This file is part of Zugferd.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 * For the full copyright and license information,
 * please view the LICENSE file that was distributed with this source code.
 * @link https://github.com/markocupic/zugferd
 */

namespace Markocupic\Zugferd\Tests\DependencyInjection;

use Markocupic\Zugferd\DependencyInjection\MarkocupicZugferdExtension;
use Markocupic\Zugferd\Zugferd\En16931Generator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class MarkocupicZugferdExtensionTest extends TestCase
{
    public function testRegistersTheGenerator(): void
    {
        $container = new ContainerBuilder();

        (new MarkocupicZugferdExtension())->load([], $container);

        $this->assertTrue($container->hasDefinition(En16931Generator::class));
        $this->assertTrue($container->getDefinition(En16931Generator::class)->isAutowired());
    }
}
