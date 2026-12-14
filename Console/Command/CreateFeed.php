<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Console\Command;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Console\Cli;
use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigProvider;
use Magmodules\Sooqr\Api\Generate\RepositoryInterface as GenerateFeedRepository;
use Magmodules\Sooqr\Model\Config\Source\FeedExecBy;
use Magmodules\Sooqr\Model\Config\Source\FeedType;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Generates the feed of one store view, or of every store view the feed is enabled for.
 */
class CreateFeed extends Command
{
    public const COMMAND_NAME = 'sooqr:feed:create';
    private const OPTION_STORE_ID = 'store-id';

    public function __construct(
        private readonly GenerateFeedRepository $generateFeedRepository,
        private readonly ConfigProvider $configProvider,
        private readonly State $state,
        ?string $name = null
    ) {
        parent::__construct($name);
    }

    /**
     * @inheritdoc
     */
    protected function configure(): void
    {
        $this->setName(self::COMMAND_NAME);
        $this->setDescription('Generate the Sooqr feed for one or all enabled store views');
        $this->addOption(self::OPTION_STORE_ID, null, InputOption::VALUE_REQUIRED, 'Store view ID');
        parent::configure();
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->state->setAreaCode(Area::AREA_FRONTEND);

        $failed = false;
        foreach ($this->getStoreIds($input) as $storeId) {
            try {
                $result = $this->generateFeedRepository->execute($storeId, FeedType::FULL, FeedExecBy::CLI);
                $output->writeln(sprintf('<info>%s</info>', $result['message']));
            } catch (\Throwable $exception) {
                $failed = true;
                $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));
            }
        }

        return $failed ? Cli::RETURN_FAILURE : Cli::RETURN_SUCCESS;
    }

    /**
     * @param InputInterface $input
     * @return int[]
     */
    private function getStoreIds(InputInterface $input): array
    {
        $storeId = $input->getOption(self::OPTION_STORE_ID);

        return $storeId
            ? [(int)$storeId]
            : $this->configProvider->getAllEnabledStoreIds();
    }
}
