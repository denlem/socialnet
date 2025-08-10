<?php
declare(strict_types = 1);

namespace App\Command;

use App\Repository\GoalRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Style\SymfonyStyle;

class GoalsStatusesUpdateCommand extends Command
{
    private LoggerInterface $logger;

    public function __construct(
        private readonly GoalRepository $goalRepository,
        LoggerInterface $logger, ?string $name = null)
    {
        $this->logger = $logger;
        parent::__construct($name);
    }

    protected function configure()
    {
        $this
            ->setName('app:goals-statuses-update')
            ->setDescription('Execute Goals Statuses Update Command...');
    }

    /**
     * {@inheritdoc}
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {

        $io = new SymfonyStyle($input, $output);
        try {
            $this->goalRepository->updateExpiredGoals();
            $io->success('Congratulations! All statuses of expired goals has been updated!');
        } catch (\Throwable $e) {
            $io->error('Something went wrong while updating goals!');
            $this->logger->error($e->getMessage());
            return 1;
        }

        return 0;
    }
}
