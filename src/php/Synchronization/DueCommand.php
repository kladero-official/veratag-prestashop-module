<?php

/**
 * Copyright since 2026 Kladero GmbH
 *
 * NOTICE OF LICENSE
 *
 * Licensed under the Academic Free License version 3.0
 *
 * This source file is subject to the Academic Free License version 3.0
 * that is bundled with this package in the file LICENSE.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/AFL-3.0
 *
 * @author    Kladero GmbH
 * @copyright Since 2026 Kladero GmbH
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */

declare(strict_types=1);

namespace VeraTag\PrestaShop\Synchronization;

use VeraTag\PrestaShop\Core\DomainError;
use VeraTag\PrestaShop\Core\ErrorCode;
use VeraTag\PrestaShop\Core\JsonDecoder;
use VeraTag\PrestaShop\Core\JsonEncoder;
use VeraTag\PrestaShop\Core\JsonObject;
use VeraTag\PrestaShop\Core\JsonList;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use VeraTag\PrestaShop\Bootstrap\ModuleFactory;

final class DueCommand extends Command
{
    public function __construct()
    {
        parent::__construct('veratag:sync:due');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $failed = false;
        foreach (ModuleFactory::shopIds() as $id) {
            try {
                $factory = ModuleFactory::forShop($id);
                $message = $factory->shop->enabled ? $factory->scheduler->tick(new \DateTimeImmutable('now', new \DateTimeZone('UTC'))) : 'skipped (disabled)';
                $output->writeln('shop=' . $id . ' ' . $message);
            } catch (DomainError $error) {
                $failed = true;
                $output->writeln('shop=' . $id . ' failed: ' . $error->getMessage());
            }
        }
        return $failed ? Command::FAILURE : Command::SUCCESS;
    }
}
