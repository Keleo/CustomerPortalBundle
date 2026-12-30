<?php

/*
 * This file is part of the "Customer-Portal plugin" for Kimai.
 *
 * For the full copyright and license information, please view the LICENSE file
 * that was distributed with this source code.
 */

namespace KimaiPlugin\CustomerPortalBundle\Tests;

namespace KimaiPlugin\CustomerPortalBundle\Tests;

use App\Entity\Customer;
use App\Entity\Project;
use KimaiPlugin\CustomerPortalBundle\Entity\SharedProjectTimesheet;
use KimaiPlugin\CustomerPortalBundle\Service\ManageService;

/**
 * Creates test data, can only be used in tests with a booted kernel.
 */
trait PortalTestTrait
{
    protected function createCustomerPortal(?string $password = null): SharedProjectTimesheet
    {
        $portal = new SharedProjectTimesheet();
        $portal->setCustomer($this->getCustomer());

        return $this->savePortal($portal, $password);
    }

    protected function createProjectPortal(?string $password = null): SharedProjectTimesheet
    {
        $portal = new SharedProjectTimesheet();
        $portal->setProject($this->getProject());

        return $this->savePortal($portal, $password);
    }

    private function savePortal(SharedProjectTimesheet $portal, ?string $password): SharedProjectTimesheet
    {
        /** @var ManageService $service */
        $service = self::getContainer()->get(ManageService::class);

        return $service->create($portal, $password);
    }

    /**
     * Creates a project for another customer.
     */
    protected function createForeignProject(): Project
    {
        $customer = new Customer('Other customer');
        $customer->setCountry('DE');
        $customer->setTimezone('Europe/Berlin');

        $project = new Project();
        $project->setName('Secret project');
        $project->setCustomer($customer);

        $em = $this->getEntityManager();
        $em->persist($customer);
        $em->persist($project);
        $em->flush();

        return $project;
    }

    protected function countPortals(): int
    {
        $this->getEntityManager()->clear();

        return $this->getEntityManager()->getRepository(SharedProjectTimesheet::class)->count([]);
    }

    protected function getCustomer(): Customer
    {
        $customer = $this->getEntityManager()->getRepository(Customer::class)->find(1);
        self::assertInstanceOf(Customer::class, $customer);

        return $customer;
    }

    protected function getProject(): Project
    {
        $project = $this->getEntityManager()->getRepository(Project::class)->find(1);
        self::assertInstanceOf(Project::class, $project);

        return $project;
    }
}
