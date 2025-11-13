<?php

namespace Athonet\CDR\Command;

use Athonet\CDR\Service\CdrConsolidatedReportService;
use Core\Service\EmailService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;

class ConsolidateReportCommand extends Command
{
    public function __construct(protected CdrConsolidatedReportService   $service,
                                private readonly LoggerInterface $logger,
                                private readonly array           $config)
    {
        parent::__construct('dolphin:cdr:reports');
    }


    protected function configure(): void
    {
        $this
            ->setDescription('cdr report')
            ->setHelp('This command processes CSV files and inserts their data into the database');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Starting CSV database insertion process');

        try {
            $data = $this->service->generate();
            $io->info($data);
         $emailService = new EmailService($this->logger, $this->config);
            $email = $this->config['cdr']['report_email'] ?? 'noc@dolphin.pe';
            $emailService->sendMultiple([$email, 'javier.sanchez@dolphin.pe'],
                'Resumen diario SMS procesados',
                'Adjunto encontrará el excel con los datos.',
                [$data]
            );

            return Command::SUCCESS;
        } catch (Throwable $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }
    }

}