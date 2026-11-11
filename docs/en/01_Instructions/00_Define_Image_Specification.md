---
title: Define image specification
---

## Define image specification

Copy `perfect_cms_images/_config/perfect_cms_images.yml.example` to `app/_config/perfect_cms_images.yml` and specify images ie:

```yml
---
Name: perfect_cms_images_custom
---
Sunnysideup\PerfectCmsImages\Api\PerfectCMSImages:
  perfect_cms_images_background_padding_color: "#cccccc"
  perfect_cms_images_image_definitions:
    "MyImage":
      width: 900 (could be zero)
      height: 300 (could be zero)
      folder: uploaded-my-images
      filetype: "png"
    "MyOtherImage":
      width: 400
      height: 0
      folder: "uploaded-my-images2"
      filetype: "jpg or gif"
    "MyThirdImage":
      width: 600
      height: 600
      folder: "uploaded-third-images"
      enforce_size: true
    "MyMinimumSizeImage":
      width: 500
      height: 500
      folder: "uploaded-min-images"
      scale_min: true
```

### `scale_min`

With `scale_min: true` (requires both `width` and `height`), the dimensions are treated as **minimums**.
The image is scaled proportionally (up or down) so that both sides are at least
the width and height specified. Nothing is cropped or padded.
`scale_min` takes precedence over `crop` and `pad`.

Examples with `width: 500, height: 500`:

- 200 x 300 becomes 500 x 750 (upscaled)
- 1200 x 800 becomes 750 x 500 (downscaled)
- 1000 x 3000 becomes 500 x 1500 (downscaled)

The same logic is available directly on any image: `$Image.ScaleMinDimensions(500, 500)` and `$Image.ScaleMinSide(500)`.

## Template Usage

```html
    $MyImage.PerfectCmsImageTag(MyImage)
```

OR

```html
    <img src="$MyImage.PerfectCmsImageLink(MyImage)" alt="$Title.ATT" />
    <img src="$MyImage.PerfectCmsImageLink(MyOtherImage)" alt="$Title.ATT" />
    <img src="$MyImage.PerfectCmsImageLinkNonRetina(MyOtherImage)" alt="$Title.ATT" />
    <img src="$MyImage.PerfectCmsImageLinkRetina(MyOtherImage)" alt="$Title.ATT" />
```
