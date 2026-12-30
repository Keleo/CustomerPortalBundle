<?php

/*
 * This file is part of the "Customer-Portal plugin" for Kimai.
 *
 * For the full copyright and license information, please view the LICENSE file
 * that was distributed with this source code.
 */

namespace KimaiPlugin\CustomerPortalBundle\Tests;

use App\Plugin\PluginInterface;
use KimaiPlugin\CustomerPortalBundle\CustomerPortalBundle;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CustomerPortalBundle::class)]
class CustomerPortalBundleTest extends TestCase
{
    public function testImplementsPluginInterface(): void
    {
        $bundle = new CustomerPortalBundle();

        self::assertInstanceOf(PluginInterface::class, $bundle);
    }
}
