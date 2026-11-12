<?php

namespace Sunnysideup\PerfectCmsImages\Api;

use LogicException;
use Psr\Log\LoggerInterface;
use SilverStripe\Assets\Filesystem;
use SilverStripe\Assets\Image;
use SilverStripe\Control\Director;
use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Flushable;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Core\Injector\Injector;
use Sunnysideup\PerfectCmsImages\Forms\PerfectCmsImagesUploadField;
use Sunnysideup\PerfectCmsImages\Model\File\PerfectCmsImageDataExtension;

class PerfectCMSImages implements Flushable
{
    use Configurable;
    use Injectable;

    /**
     * background image for padded images...
     */
    private static string $perfect_cms_images_background_padding_color = '#cccccc';

    private static array $perfect_cms_images_image_definitions = [];

    public const MULTI_USE_CODE = 'multiuse';

    public const UNUSED_CODE = 'unused';

    /**
     *.htaccess content for assets ...
     *
     * @var string
     */
    private static $htaccess_content = <<<'EOT'
RewriteEngine On
RewriteBase /

RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.+)\.(v[A-Za-z0-9]+)\.(png|jpg|gif|svg|webp|avif)$ $1.$3 [L]

EOT;

    private static $unused_images_folder_name = 'unusedimages';

    private static $multiuse_images_folder_name = 'multiuseimages';

    /**
     * used to set the max width of the media value for mobile images,
     * eg <source srcset="small.jpg, small2x.jpg 2x" media="(max-width: 600px)">.
     *
     * @var string
     */
    private static $mobile_media_max_width = '600px';

    /*
     * Images Titles will be appended to the links only
     * if the ClassName of the Image is in this array
     * @var array
     *
     */
    private static $perfect_cms_images_append_title_to_image_links_classes = [
        Image::class,
    ];

    private static $retina_multiplier = 2;

    /**
     * force resample, put htaccess content if it does not exists.
     */
    public static function flush()
    {
        // flush runs before any authentication: only dev mode or the command line may use this (no member is available yet at flush time).
        if (isset($_GET['forceresample']) && (Director::isDev() || Director::is_cli())) {
            Config::modify()->set(Image::class, 'force_resample', true);
        }

        if (class_exists('HashPathExtension')) {
            if (! file_exists(ASSETS_PATH)) {
                Filesystem::makeFolder(ASSETS_PATH);
            }

            $fileName = ASSETS_PATH . '/.htaccess';
            if (! file_exists($fileName)) {
                $string = Config::inst()->get(PerfectCMSImages::class, 'htaccess_content');
                file_put_contents($fileName, $string);
            }
        }
    }

    public static function is_valid_image_name(string $name): bool
    {
        $sizes = self::get_all_values_for_images();
        return isset($sizes[$name]) && is_array($sizes[$name]);
    }

    public static function get_description_for_cms(string $name): string
    {
        $widthRecommendation = (int) PerfectCMSImages::get_width($name);
        $heightRecommendation = (int) PerfectCMSImages::get_height($name);
        $useRetina = PerfectCMSImages::use_retina($name);
        $recommendedFileType = PerfectCMSImages::get_file_type($name);
        $multiplier = PerfectCMSImages::get_multiplier($useRetina);
        if ('' === $recommendedFileType) {
            $recommendedFileType = 'webp';
        }

        if (0 !== $widthRecommendation) {
            //cater for retina
            $widthRecommendation *= $multiplier;
            $actualWidthDescription = $widthRecommendation . 'px';
        } else {
            $actualWidthDescription = 'flexible';
        }

        if (0 !== $heightRecommendation) {
            //cater for retina
            $heightRecommendation *= $multiplier;
            $actualHeightDescription = $heightRecommendation . 'px';
        } else {
            $actualHeightDescription = 'flexible';
        }

        $rightTitle = '<span>';

        if (self::is_scale_min($name) && 0 !== $widthRecommendation && 0 !== $heightRecommendation) {
            $rightTitle .= "Image will be scaled (not cropped) to be <strong>at least {$actualWidthDescription}</strong> wide and <strong>at least {$actualHeightDescription}</strong> tall.";
        } elseif ('flexible' === $actualWidthDescription) {
            $rightTitle .= 'Image width is flexible';
        } else {
            $rightTitle .= sprintf('Ideally, this is image is <strong>%s</strong> wide', $actualWidthDescription);
        }

        if (! (self::is_scale_min($name) && 0 !== $widthRecommendation && 0 !== $heightRecommendation)) {
            $rightTitle .= ' and ';

            if ('flexible' === $actualHeightDescription) {
                $rightTitle .= 'height is flexible.';
            } else {
                $rightTitle .= sprintf(' <strong>%s</strong> tall.', $actualHeightDescription);
            }
        }

        $rightTitle .= '<br />';
        $maxSizeInKilobytes = PerfectCMSImages::max_size_in_kilobytes($name);
        if (0 !== $maxSizeInKilobytes) {
            $rightTitle .= 'Maximum file size: ' . round($maxSizeInKilobytes / 1024, 2) . ' megabyte.';
            $rightTitle .= '<br />';
        }

        if (strlen($recommendedFileType) < 5) {
            $rightTitle .= 'The recommend file type (file extension) is <strong>' . $recommendedFileType . '</strong>.';
        } else {
            $rightTitle .= 'File type recommendation: <strong>' . $recommendedFileType . '</strong>.';
        }

        $rightTitle .= '<br />Not sure how to proceed? Use a service <a href="https://tinypng.com/" target="_blank" rel="noreferrer">TinyPNG</a> to reduce the file size and convert it.';

        return $rightTitle . '</span>';
    }

    public static function use_retina(string $name): bool
    {
        return self::get_one_value_for_image($name, 'use_retina', true);
    }

    public static function get_multiplier(bool $useRetina): int
    {
        $multiplier = 1;
        if ($useRetina) {
            $multiplier = Config::inst()->get(PerfectCMSImages::class, 'retina_multiplier');
        }

        if (! $multiplier) {
            $multiplier = 1;
        }
        if ($multiplier < 1) {
            $multiplier = 1;
        }
        if ($multiplier > 4) {
            $multiplier = 4;
        }
        return (int) $multiplier;
    }

    public static function is_crop(string $name): bool
    {
        return self::get_one_value_for_image($name, 'crop', false);
    }

    public static function is_pad(string $name): bool
    {
        return self::get_one_value_for_image($name, 'pad', false);
    }

    /**
     * If true, width and height are treated as minimums:
     * the image is scaled proportionally (up or down) so that BOTH sides are
     * at least the width and height specified. Nothing is cropped.
     */
    public static function is_scale_min(string $name): bool
    {
        return (bool) self::get_one_value_for_image($name, 'scale_min', false);
    }

    /**
     * @return int|string
     */
    public static function get_width(string $name, bool $forceInteger = false)
    {
        $v = self::get_one_value_for_image($name, 'width', 0);
        if ($forceInteger) {
            $v = (int) $v;
        }

        return $v;
    }

    /**
     * @return int|string
     */
    public static function get_height(string $name, bool $forceInteger = false)
    {
        $v = self::get_one_value_for_image($name, 'height', 0);
        if ($forceInteger) {
            $v = (int) $v;
        }

        return $v;
    }

    public static function has_mobile($name): bool
    {
        return self::get_mobile_width($name, true) || self::get_mobile_height($name, true);
    }

    /**
     * @return int?string
     */
    public static function get_mobile_width(string $name, bool $forceInteger = false)
    {
        $v = self::get_one_value_for_image($name, 'mobile_width', 0);
        if ($forceInteger) {
            $v = (int) $v;
        }

        return $v;
    }

    /**
     * @return int|string
     */
    public static function get_mobile_height(string $name, bool $forceInteger = false)
    {
        $v = self::get_one_value_for_image($name, 'mobile_height', 0);
        if ($forceInteger) {
            $v = (int) $v;
        }

        return $v;
    }

    public static function get_folder(string $name): string
    {
        $defaultName = self::name_to_url_segment($name);

        return self::get_one_value_for_image($name, 'folder', $defaultName);
    }

    private static function name_to_url_segment(string $name): string
    {
        // 1. Add a hyphen before any capital letter (except at the very start of the string)
        $name = preg_replace('/(?<!^)([A-Z])/', '-$1', $name);

        // 2. Replace spaces and underscores with hyphens in one go
        $name = str_replace([' ', '_'], '-', $name);

        // 3. Convert to lowercase
        $name = strtolower($name);

        // 4. Strip everything except lowercase letters, numbers, and hyphens
        $name = preg_replace('/[^a-z0-9\-]/', '', $name);

        // 5. Clean up any consecutive hyphens (e.g., if "My_Folder" became "my--folder")
        $name = preg_replace('/-+/', '-', $name);

        // 6. Trim hyphens off the very start or end of the string
        $name = trim($name, '-');

        return $name;
    }

    public static function move_to_right_folder(string $name): bool
    {
        return self::get_one_value_for_image($name, 'move_to_right_folder', true);
    }


    public static function max_size_in_kilobytes(string $name): int
    {
        $maxSizeInKilobytes = self::get_one_value_for_image($name, 'max_size_in_kilobytes', 0);
        if (! $maxSizeInKilobytes) {
            $maxSizeInKilobytes = Config::inst()->get(PerfectCmsImagesUploadField::class, 'max_size_in_kilobytes');
        }

        return (int) $maxSizeInKilobytes;
    }

    public static function get_file_type(string $name): string
    {
        return self::get_one_value_for_image($name, 'filetype', 'webp');
    }

    public static function get_enforce_size(string $name): bool
    {
        return self::get_one_value_for_image($name, 'enforce_size', false);
    }

    /**
     * @return null|string
     */
    public static function get_mobile_media_width(string $name)
    {
        return self::get_one_value_for_image(
            $name,
            'mobile_media_max_width',
            Config::inst()->get(PerfectCMSImages::class, 'mobile_media_max_width')
        );
    }

    public static function get_padding_bg_colour(string $name): string
    {
        return self::get_one_value_for_image(
            $name,
            'padding_bg_colour',
            Config::inst()->get(PerfectCMSImages::class, 'perfect_cms_images_background_padding_color')
        );
    }

    public static function image_info_available(string $name): bool
    {
        $sizes = self::get_all_values_for_images();
        //print_r($sizes);die();
        return isset($sizes[$name]);
    }

    protected static $_cache_image_info = [];

    public static function get_all_values_for_images(): array
    {
        if (empty(self::$_cache_image_info)) {
            self::$_cache_image_info = Config::inst()->get(
                PerfectCMSImages::class,
                'perfect_cms_images_image_definitions'
            ) ?: [];
        }

        return self::$_cache_image_info;
    }

    public static function get_loading_style(string $name): string
    {
        return self::get_one_value_for_image($name, 'loading_style', 'lazy');
    }

    public static function legacy_check(): void
    {
        $test = Config::inst()->get(
            PerfectCmsImageDataExtension::class,
            'perfect_cms_images_image_definitions'
        ) ?: [];
        if (! empty($test)) {
            Injector::inst()->get(LoggerInterface::class)->info('PerfectCmsImageDataExtension is deprecated. Please use PerfectCMSImages instead: ' . self::class);
            throw new LogicException('PerfectCmsImageDataExtension is deprecated. Please use PerfectCMSImages instead: ' . self::class);
        }

        $test = Config::inst()->get(
            PerfectCMSImages::class,
            'perfect_cms_images_image_definitions'
        ) ?: [];
        if (empty($test)) {
            Injector::inst()->get(LoggerInterface::class)->info('PerfectCMSImages is now used for image definitions, but it is empty!');
            throw new LogicException('PerfectCMSImages is now used for image definitions, but it is empty!');
        }
    }

    public static function get_resizer_conversion(string $name): array
    {
        // if(class_exists('\\Sunnysideup\\ScaledUploads\\Api\\Resizer')) {
        //     if(self::get_auto_resize($name))
        //     $array = [
        //         'maxWidth' => self::get_width()
        //         'maxHeight' =>
        //         'maxSizeInMb' =>
        //         'maxSizeInMb' =>
        //     ]
        // }
        // $sizes = self::get_all_values_for_images();
        // *     - width: 3200
        // *     - height: 3200
        // *     - max_mb: 0.4
        // *     - folder: "myfolder"
        // *     - filetype: "try jpg"
        // *     - enforce_size: false
        // *     - skip_auto_resize: false
        // *     - skip_auto_convert: false
        // *     - folder: my-image-folder-a
        // *     - filetype: "jpg or a png with a transparant background"
        // *     - use_retina: true
        // *     - padding_bg_colour: '#dddddd'
        // *     - crop: true
        // *     - scale_min: true
        // *     - move_to_right_folder: true
        // *     - loading_style: 'eager'
        // *     - used_by:
        // *       - MyClass.MyHasOne
        // *       - MyOtherClass.MyHasManyMethod
        // *       - MyOtherClass.MyManyManyRel
        return [];
    }

    /**
     * @param mixed $default - optional
     *
     * @return mixed
     */
    protected static function get_one_value_for_image(string $name, string $key, $default = '')
    {
        $sizes = self::get_all_values_for_images();
        if (! isset($sizes[$name])) {
            user_error(
                'No information for image with the name: ' . ($name !== '' && $name !== '0' ? $name : 'unknown') . '. Value required is ' . $key . '. Please check your config/perfect_cms_images.yml file.',
                E_USER_WARNING
            );
        }

        return $sizes[$name][$key] ?? $default;
        // Injector::inst()->get(LoggerInterface::class)->info('no information for image with the name: ' . $name . '.' . $key);
    }
}
