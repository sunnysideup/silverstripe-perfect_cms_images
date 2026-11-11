<?php

declare(strict_types=1);

namespace Sunnysideup\PerfectCmsImages\Model\File;

use SilverStripe\Assets\Image;
use SilverStripe\Assets\Storage\AssetContainer;
use SilverStripe\Assets\Storage\DBFile;
use SilverStripe\Core\Extension;
use Sunnysideup\PerfectCmsImages\Api\ImageManipulations;

/**
 * Scales an image proportionally so that BOTH sides are at least the given
 * minimum. The image is scaled up or down so the "tight" side exactly matches
 * its minimum and the other side is larger. Nothing is cropped.
 *
 * Examples with ScaleMinDimensions(500, 500):
 *   200 x 300   -> 500 x 750    (upscaled)
 *   1200 x 800  -> 750 x 500    (downscaled)
 *   1000 x 3000 -> 500 x 1500   (downscaled)
 *
 * Template: $Image.ScaleMinDimensions(500, 500)
 * PHP:      $image->ScaleMinDimensions(500, 500)
 *
 * This is also available as a PerfectCMSImages definition option: `scale_min: true`
 *
 * @extends Extension<Image|DBFile>
 */
class ImageMinDimensionsExtension extends Extension
{
    public function ScaleMinDimensions(int $minWidth = 500, int $minHeight = 500): ?AssetContainer
    {
        /** @var Image|DBFile $owner */
        $owner = $this->getOwner();

        if (! $owner->exists() || ! $owner->getIsImage()) {
            return null;
        }

        $instruction = ImageManipulations::get_scale_min_instruction(
            (int) $owner->getWidth(),
            (int) $owner->getHeight(),
            $minWidth,
            $minHeight
        );

        if (null === $instruction) {
            return $owner;
        }

        [$method, $size] = $instruction;

        return $owner->{$method}($size);
    }

    /**
     * Shortcut: $Image.ScaleMinSide(500).
     */
    public function ScaleMinSide(int $size = 500): ?AssetContainer
    {
        return $this->ScaleMinDimensions($size, $size);
    }
}
