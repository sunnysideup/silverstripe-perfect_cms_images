<?php

declare(strict_types=1);

namespace Sunnysideup\PerfectCmsImages\Tasks;

use SilverStripe\Dev\BuildTask;
use SilverStripe\PolyExecution\PolyOutput;
use Sunnysideup\PerfectCmsImages\Api\SortOutFolders;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Override;
use SilverStripe\Control\Director;
use Symfony\Component\Console\Input\InputOption;

class SortOutFoldersTask extends BuildTask
{
    protected static string $commandName = 'sort-out-image-folders';

    protected string $title = 'Careful: experimental - MOVE ALL IMAGES THAT ARE IN A FOLDER AND SHOULD NOT BE THERE';

    protected static string $description = 'Goes through all the perfect cms images, checks what folder they write to and moves any images that should not be there. Dry run by default: add --forreal to really move the files.';

    #[Override]
    public function getOptions(): array
    {
        return [
            new InputOption('forreal', null, InputOption::VALUE_NONE, 'Really move the files (without this option nothing is moved)'),
        ];
    }

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        $forReal = (bool) $input->getOption('forreal');
        if ($forReal && ! Director::is_cli()) {
            $output->writeln('This task can only be run on the command line.');

            return Command::FAILURE;
        }

        if (! $forReal) {
            $output->writeln('DRY RUN: nothing is moved. Add --forreal to really move the files.');
        }

        SortOutFolders::create()
            ->setDryRun(! $forReal)
            ->runStandard();

        return Command::SUCCESS;
    }
}
