<?php

declare(strict_types=1);

namespace Sunnysideup\PerfectCmsImages\Tasks;

use FilesystemIterator;
use Override;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SilverStripe\Control\Director;
use SilverStripe\Dev\BuildTask;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * Class DeleteGeneratedImagesTask.
 *
 * Hack to allow removing manipulated images
 * This is needed occasionally when manipulation functions change
 * It isn't directly possible with core so this is a workaround
 *
 * @see https://github.com/silverstripe/silverstripe-assets/issues/109
 * @codeCoverageIgnore
 */
class DeleteAllVariants extends BuildTask
{
    protected static string $commandName = 'delete-all-variants';

    protected string $title = 'Careful: experimental - DELETE ALL IMAGE VARIANTS';

    protected static string $description = 'Delete all the variants';

    protected function execute(InputInterface $input, PolyOutput $output): int
    {
        $go = (bool) $input->getOption('go');
        if ($go && ! Director::is_cli()) {
            $output->writeln('This task can only be run on the command line.');

            return Command::FAILURE;
        }

        $base = defined('ASSETS_PATH') ? ASSETS_PATH : Director::baseFolder() . '/public/assets';
        $base = realpath($base);
        if (! $base || ! is_dir($base)) {
            $output->writeln('Could not find the assets folder.');

            return Command::FAILURE;
        }

        $pattern = '/__(Fit|Fill|ResizedImage|Scale|Resampled).*\.(jpg|webp|png|jpeg)$/i';
        $count = 0;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $fileInfo) {
            if (! $fileInfo->isFile() || $fileInfo->isLink()) {
                continue;
            }

            $path = $fileInfo->getPathname();
            if (! preg_match($pattern, $path)) {
                continue;
            }

            // never leave the assets folder.
            $real = realpath($path);
            if (! $real || !str_starts_with($real, $base . DIRECTORY_SEPARATOR)) {
                continue;
            }

            ++$count;
            if ($go) {
                $output->writeln(@unlink($real) ? 'Deleted ' . $real : 'Could not delete ' . $real);
            } else {
                $output->writeln($real);
            }
        }

        $output->writeln($go
            ? sprintf('Deleted %d variants.', $count)
            : sprintf('Found %d variants. Add --go to delete them.', $count));

        return Command::SUCCESS;
    }

    #[Override]
    public function getOptions(): array
    {
        return array_merge(
            parent::getOptions(),
            [
                new InputOption(
                    'go',
                    'g',
                    InputOption::VALUE_NONE,
                    'Execute removal commands instead of dry run'
                ),
            ]
        );
    }
}
