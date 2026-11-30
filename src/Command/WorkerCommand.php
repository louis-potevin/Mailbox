<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\TransferJobRepository;
use App\Transfer\Runner;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('app:worker', 'Works on transfers. Stops by itself after a while: run it in a loop.')]
final readonly class WorkerCommand
{
    public function __construct(
        private TransferJobRepository $jobs,
        private Runner $runner,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[Option('Seconds before it stops')] int $time = 600): int
    {
        $end = time() + $time;
        while (time() < $end) {
            $job = $this->jobs->take();
            if (null === $job) {
                sleep(min(3, max(0, $end - time())));
                continue;
            }
            $io->writeln($job->id.' '.$job->address, $io::VERBOSITY_VERBOSE);
            $this->runner->run($job, min(60, max(5, $end - time())));
        }

        return Command::SUCCESS;
    }
}
