<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Product;

use SilverShop\Model\Variation\Variation;
use SilverShop\Page\Product;
use SilverStripe\Assets\Image;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\DataObject;
use SilverStripe\SiteConfig\SiteConfig;

/**
 * The photos and videos of a product: its own (with silvershop-suite/product-gallery all of them), then those of its
 * variations, each once. The shop's default image is only here when there is nothing else.
 */
final class ProductImages
{
    private const GALLERY = 'GalleryItems';

    /**
     * @var \WeakMap<Product, self>|null
     */
    private static ?\WeakMap $products = null;

    /**
     * @var array<int|string, ArrayData> a photo by its ID, a video by its address
     */
    private array $images = [];

    /**
     * @var array<int, int|string> by the ID of the variation
     */
    private array $firstOfVariation = [];

    private function __construct(private readonly Product $product)
    {
        $media = [];
        foreach ($this->mediaOf($product) as $row) {
            $media[$this->key($row)] = [$row, []];
        }
        $media += $this->mediaOfVariations();
        // Core gives a product without a photo the shop's default one.
        $default = $product->getField('ImageID') ? 0 : (int) SiteConfig::current_site_config()->DefaultProductImageID;
        if (count($media) > 1) {
            unset($media[$default]);
        }
        foreach ($media as $key => [$row, $values]) {
            $this->add($key, $row, $values);
        }
    }

    public static function of(Product $product): self
    {
        self::$products ??= new \WeakMap();

        return self::$products[$product] ??= new self($product);
    }

    /**
     * Each with Image (of a video: the picture before it plays), Alt, Number (from 1) and Video: null, or its Source
     * (to play it in the page), Link (its own page) and Provider.
     *
     * @return ArrayList<ArrayData>
     */
    public function list(): ArrayList
    {
        return ArrayList::create(array_values($this->images));
    }

    /**
     * Which one to show for a variation, from 1; 0 for none.
     */
    public function number(Variation $variation): int
    {
        return (int) ($this->images[$this->firstOfVariation[$variation->ID] ?? 0]->Number ?? 0);
    }

    /**
     * The photos and videos of the variations, each with what the variations that share it have in common: several
     * sizes of one colour often have one photo.
     *
     * @return array<int|string, array{ArrayData, array<int, int>}>
     */
    private function mediaOfVariations(): array
    {
        $rows = ProductChoices::of($this->product)->variations();
        $withGallery = $this->withGallery(array_column($rows, 'variation'));
        $found = [];
        foreach ($rows as ['variation' => $variation, 'values' => $values]) {
            $media = isset($withGallery[$variation->ID])
                ? $this->mediaOf($variation)
                : [$this->photo($variation->Image())];
            foreach (array_filter($media) as $row) {
                $key = $this->key($row);
                $this->firstOfVariation[$variation->ID] ??= $key;
                $found[$key] = [$row, array_intersect_assoc($found[$key][1] ?? $values, $values)];
            }
        }

        return $found;
    }

    /**
     * The variations with photos or videos of their own besides core's one photo. Asked at once: most have none.
     *
     * @param list<Variation> $variations
     * @return array<int, int> by ID
     */
    private function withGallery(array $variations): array
    {
        $class = $variations === []
            ? null
            : DataObject::getSchema()->hasManyComponent($variations[0]::class, self::GALLERY);
        if (!$class) {
            return [];
        }

        return array_flip(DataObject::get($class)->filter([
            'ParentID' => array_map(static fn (Variation $variation): int => (int) $variation->ID, $variations),
            'ParentClass' => array_unique(array_map(get_class(...), $variations)),
        ])->columnUnique('ParentID'));
    }

    /**
     * @return list<ArrayData>
     */
    private function mediaOf(Product|Variation $owner): array
    {
        $media = $this->ask($owner, 'getAllMedia');
        if ($media) {
            return array_values($media->toArray());
        }
        $media = [];
        foreach ($this->ask($owner, 'getAllImages') ?? [$owner->Image()] as $image) {
            $media[] = $this->photo($image);
        }

        return array_values(array_filter($media));
    }

    /**
     * What a method of the gallery module answers; null without it.
     */
    private function ask(DataObject $owner, string $method): mixed
    {
        return $owner->hasMethod($method) ? $owner->{$method}() : null;
    }

    private function photo(?Image $image): ?ArrayData
    {
        return $image?->exists() ? ArrayData::create(['Image' => $image]) : null;
    }

    private function key(ArrayData $media): int|string
    {
        return (string) $media->EmbedSrc ?: (int) $media->Image?->ID;
    }

    /**
     * @param array<int, int> $values of the variation it belongs to
     */
    private function add(int|string $key, ArrayData $media, array $values): void
    {
        $image = $media->EmbedSrc ? $media->Poster : $media->Image;
        // A file that is missing or damaged has no smaller version. A video can do without its picture.
        $image = $image?->exists() && $image->FitMax(1200, 1200) ? $image : null;
        if (!$image && !$media->EmbedSrc) {
            return;
        }

        $name = ProductChoices::of($this->product)->nameOf($values);
        // In the gallery the shop can say what is on it.
        $caption = $media->GalleryItemID ? (string) $media->Title : '';
        $this->images[$key] = ArrayData::create([
            'Image' => $image,
            'Alt' => $caption ?: implode(', ', array_filter([(string) $this->product->Title, $name])),
            'Number' => count($this->images) + 1,
            'Video' => $media->EmbedSrc ? $this->video((string) $media->EmbedSrc) : null,
        ]);
    }

    private function video(string $source): ArrayData
    {
        $link = $source;
        if (preg_match('~youtube[^/]*/embed/([\w-]+)~', $source, $matches) === 1) {
            $link = 'https://www.youtube.com/watch?v=' . $matches[1];
        } elseif (preg_match('~player\.vimeo\.com/video/(\d+)~', $source, $matches) === 1) {
            $link = 'https://vimeo.com/' . $matches[1];
        }

        return ArrayData::create([
            'Source' => $source,
            'Link' => $link,
            'Provider' => str_contains($link, 'vimeo.com') ? 'Vimeo' : 'YouTube',
        ]);
    }
}
