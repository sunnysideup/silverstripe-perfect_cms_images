<?php

namespace Sunnysideup\PerfectCmsImages\Api;

use SilverStripe\Assets\Image;
use SilverStripe\Control\Controller;
use SilverStripe\Control\Director;
use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Convert;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\SiteConfig\SiteConfig;
use Sunnysideup\PerfectCmsImages\Control\PlaceHolderImageCreator;

class ImageManipulations
{
    use Configurable;
    use Injectable;

    private static $imageLinkCache = [];

    /**
     * work out the best image link.
     *
     * There are basically three options:
     * a. if the height and/or width matches or is smaller than it should be
     *    then just return natural image
     * b. if crop is set to true then Fill
     * c. otherwise resize Height/Width/Both
     *
     * @param Image     $image
     * @param null|bool $useRetina     optional
     * @param null|bool $forMobile     optional
     * @param null|int  $resizeToWidth optional
     */
    public static function get_image_link($image, string $name, ?bool $useRetina = null, ?bool $forMobile = null, ?int $resizeToWidth = 0): string
    {
        if ($image->IsSVG()) {
            return $image->getURL();
        }
        // if specified to use retina, then check if it is needed at all.
        if ($useRetina) {
            $useRetina = PerfectCMSImages::use_retina($name);
        }

        $cacheKey =
            implode(
                '_',
                array_filter(
                    [
                        $image->ID,
                        $name,
                        ($useRetina ? 'Y' : 'N'),
                        ($forMobile ? 'MY' : 'MN'),
                        $resizeToWidth,
                    ]
                )
            );
        if (! array_key_exists($cacheKey, self::$imageLinkCache)) {
            $link = '';
            if ($forMobile) {
                $perfectWidth = (int) PerfectCMSImages::get_mobile_width($name, true);
                $perfectHeight = (int) PerfectCMSImages::get_mobile_height($name, true);
                if (! $perfectHeight && ! $perfectWidth) {
                    self::$imageLinkCache[$cacheKey] = '';
                    return self::$imageLinkCache[$cacheKey];
                }
            } else {
                $perfectWidth = (int) PerfectCMSImages::get_width($name, true);
                $perfectHeight = (int) PerfectCMSImages::get_height($name, true);
            }

            $useCrop = PerfectCMSImages::is_crop($name);
            $usePad = PerfectCMSImages::is_pad($name);
            $useScaleMin = PerfectCMSImages::is_scale_min($name);

            $multiplier = PerfectCMSImages::get_multiplier($useRetina);
            $perfectWidth *= $multiplier;
            $perfectHeight *= $multiplier;

            //get current width and height
            $myWidth = $image->getWidth();
            $myHeight = $image->getHeight();
            //if we are trying to resize to a width that is small than the perfect width
            //and the resize width is small than the current width, then lets resize...
            if (0 !== (int) $resizeToWidth && ($resizeToWidth < $perfectWidth && $resizeToWidth < $myWidth)) {
                $perfectWidth = $resizeToWidth;
            }

            $link = null;
            if ($perfectWidth && $perfectHeight) {
                //if the height or the width are already perfect then we can not do anything about it.
                if ($myWidth === $perfectWidth && $myHeight === $perfectHeight) {
                    $link = $image->getURL();
                } elseif ($useScaleMin) {
                    // both sides at least as big as required, nothing is cropped.
                    $instruction = self::get_scale_min_instruction(
                        (int) $myWidth,
                        (int) $myHeight,
                        $perfectWidth,
                        $perfectHeight
                    );
                    $link = $instruction
                        ? $image->getImageLinkCachedIfExists($instruction[0], $instruction[1])
                        : $image->getURL();
                } elseif ($usePad && ($myWidth < $perfectWidth || $myHeight < $perfectHeight)) {
                    $link = $image->getImageLinkCachedIfExists(
                        'Pad',
                        $perfectWidth,
                        $perfectHeight,
                        PerfectCMSImages::get_padding_bg_colour($name)
                    );
                } elseif ($useCrop) {
                    $link = $image->getImageLinkCachedIfExists(
                        'Fill',
                        $perfectWidth,
                        $perfectHeight
                    );
                } else {
                    $link = $image->getImageLinkCachedIfExists(
                        'FitMax',
                        $perfectWidth,
                        $perfectHeight
                    );
                }
            } elseif ($perfectWidth) {
                if ($myWidth === $perfectWidth) {
                    $link = $image->getURL();
                } elseif ($useCrop) {
                    $link = $image->getImageLinkCachedIfExists(
                        'Fill',
                        $perfectWidth,
                        $myHeight
                    );
                } else {
                    $link = $image->getImageLinkCachedIfExists(
                        'ScaleWidth',
                        $perfectWidth
                    );
                }
            } elseif ($perfectHeight !== 0) {
                if ($myHeight === $perfectHeight) {
                    $link = $image->getUrl();
                } elseif ($useCrop) {
                    $link = $image->getImageLinkCachedIfExists(
                        'Fill',
                        $myWidth,
                        $perfectHeight
                    );
                } else {
                    $link = $image->getImageLinkCachedIfExists(
                        'ScaleHeight',
                        $perfectHeight
                    );
                }
            } else {
                // not for mobile, we definitely want to have some sort of link!
                $link = $image->getUrl();
            }

            self::$imageLinkCache[$cacheKey] = (string) $link;
        }

        return self::$imageLinkCache[$cacheKey];
    }

    /**
     * Works out how to scale an image proportionally so that BOTH sides are
     * at least the minimum width and height. Nothing is cropped.
     * Scales up and down.
     *
     * @return null|array [method, size] - e.g. ['ScaleWidth', 500] - or null if no scaling can be worked out
     */
    public static function get_scale_min_instruction(int $width, int $height, int $minWidth, int $minHeight): ?array
    {
        if ($width <= 0 || $height <= 0 || $minWidth <= 0 || $minHeight <= 0) {
            return null;
        }

        // The larger ratio wins, so both sides end up >= their minimum.
        // ScaleWidth / ScaleHeight both upscale and downscale
        // (unlike ScaleMaxWidth / ScaleMaxHeight, which never upscale).
        return ($minWidth / $width) >= ($minHeight / $height)
            ? ['ScaleWidth', $minWidth]
            : ['ScaleHeight', $minHeight];
    }

    /**
     * back-up image.
     *
     * @return null|Image
     */
    public static function get_backup_image(string $name)
    {
        $image = null;
        $backupObject = SiteConfig::current_site_config();
        if ($backupObject->hasMethod($name)) {
            $image = $backupObject->{$name}();
        }

        return $image;
    }

    /**
     * placeholder image.
     */
    public static function get_placeholder_image_tag(string $name): string
    {
        $multiplier = PerfectCMSImages::get_multiplier(true);
        $perfectWidth = (int) PerfectCMSImages::get_width($name, true);
        $perfectHeight = (int) PerfectCMSImages::get_height($name, true);
        $perfectWidth *= $multiplier;
        $perfectHeight *= $multiplier;
        if ($perfectWidth || $perfectHeight) {
            if (0 === $perfectWidth && $perfectHeight === 0) {
                $perfectWidth = 200;
            } elseif (0 === $perfectWidth) {
                $perfectWidth = $perfectHeight;
            } elseif ($perfectHeight === 0) {
                $perfectHeight = $perfectWidth;
            }

            $text = sprintf('%s x %s /2 = ', $perfectWidth, $perfectHeight) . round($perfectWidth / 2) . ' x ' . round($perfectHeight / 2) . '';
            return PlaceHolderImageCreator::get_link($perfectWidth, $perfectHeight, $text);
        }

        return PlaceHolderImageCreator::get_link(1500, 1500, 'no size set');
    }

    public static function add_fake_parts($image, string $link): string
    {
        // first get the timestamp
        $time1 = strtotime((string) $image->LastEdited);
        $time2 = 0;
        $path = Controller::join_links(Director::baseFolder(), PUBLIC_DIR, $link);
        if (file_exists($path)) {
            $time2 = filemtime($path);
        }

        // first convert to hash extension
        if (class_exists('HashPathExtension')) {
            /** @var null|Controller $curr */
            $curr = Controller::curr();
            if ($curr && $curr->hasMethod('HashPath')) {
                $link = $curr->HashPath($link, false);
            }
        }

        // now you can add the time
        $link .= '?time=' . max($time1, $time2);

        // finally add the title
        if ($image->Title) {
            $imageClasses = Config::inst()->get(PerfectCMSImages::class, 'perfect_cms_images_append_title_to_image_links_classes');
            if (in_array($image->ClassName, $imageClasses, true)) {
                $link .= '&title=' . urlencode(Convert::raw2att($image->Title));
            }
        }

        return $link;
    }
}
