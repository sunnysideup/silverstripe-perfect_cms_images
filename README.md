# Silverstripe perfect cms images module
[![Build Status](https://travis-ci.org/sunnysideup/silverstripe-perfect_cms_images.svg?branch=master)](https://travis-ci.org/sunnysideup/silverstripe-perfect_cms_images)
[![Scrutinizer Code Quality](https://scrutinizer-ci.com/g/sunnysideup/silverstripe-perfect_cms_images/badges/quality-score.png?b=master)](https://scrutinizer-ci.com/g/sunnysideup/silverstripe-perfect_cms_images/?branch=master)
[![codecov.io](https://codecov.io/github/sunnysideup/silverstripe-perfect_cms_images/coverage.svg?branch=master)](https://codecov.io/github/sunnysideup/silverstripe-perfect_cms_images?branch=master)

[![Latest Stable Version](https://poser.pugx.org/sunnysideup/perfect_cms_images/version)](https://packagist.org/packages/sunnysideup/perfect_cms_images)
[![License](https://poser.pugx.org/sunnysideup/perfect_cms_images/license)](https://packagist.org/packages/sunnysideup/perfect_cms_images)
[![Monthly Downloads](https://poser.pugx.org/sunnysideup/perfect_cms_images/d/monthly)](https://packagist.org/packages/sunnysideup/perfect_cms_images)


## TL;DR

### Features

- Provide content editor with information on image size and type
- Automatically generate & provide _retina ready_ images

### Prerequisites

Designed for use with images that are always the same size.

### What it does

    * Provides clear instructions accompanying upload field in the CMS
    * Generates higher resolution (double size) images for retina displays
    * Saves the image in a specific folder
    * Ensures the image is valid and not too large in file size
    * Provides a backup image
    * Adds a placeholder image when there is no backup
    * Allows for SVGs and for WebP Images

### Instructions

[CHILDREN Folder=01_Instructions]

#### Nota Bene

- use a unique image name for each image field you add to the site
   e.g. call an image AccountsBanner instead of Banner
- dont double the image sizes
- you can choose to only set the standard height or the width

### Important Note for those using Hash Path module

Note that you can use `perfect_cms_images_append_title_to_image_links_classes`
to add titles to images so that you get better SEO results.
For this you will need to strip out the title part from the link using `.htaccess` (see bottom of this info)

If you are using the Hash Path module then a hash path will be added to all links created by the Perfect CMS Images module.  To ensure that your images will be displayed you may need to add the following to your .htaccess file in the Assets folder.

```apacheconfig
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^(.+)\.(v[A-Za-z0-9]+)\.(js|css|png|PNG|jpg|JPG|gif|GIF)$ $1.$3 [L]
</IfModule>
```

### Credits

Special thank you to Klemen Novak for help with this module.


## Requirements



See [composer.json](composer.json) for details


### Suggested Modules



See [composer.json](composer.json) for details


## Installation


```
composer require sunnysideup/perfect_cms_images
```

### Configuration



In the `_config` folder you will find the `perfect_cms_images.yml.example`
file that shows options for the configuration of this module.

We recommend that you:

  1. copy these `perfect_cms_images.yml.example` files into your
`app/_config` folder (where available - otherwise search for `private static $` in the module to see what can be configured)
  2. remove the .example extension,
  3. delete the lines you do not care about, and
  4. adjust the configurations that you would like to use.


## Contributing



We welcome any contributions. See [CONTRIBUTING.md](CONTRIBUTING.md) for more details.

## Paid assistance



You can pay us to create an improved / adapted version of this module for your own projects.  Please contact us if you like to find out more: [www.sunnysideup.co.nz](http://www.sunnysideup.co.nz).  For exmaple, we can write tests for this module.  

## Author



Sunny Side Up Ltd.


## Care to see more modules?

To find other modules, please visit [ssmods.com](http://ssmods.com/).
