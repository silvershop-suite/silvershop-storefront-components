<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Email;

use SilverStripe\Assets\File;
use SilverStripe\Assets\Storage\AssetStore;
use SilverStripe\Assets\Storage\DBFile;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Injector\Injectable;

/**
 * Images that mail programs can show: png, jpg and gif, at a fixed size (twice as many pixels for sharp screens), that
 * everybody may see.
 */
class EmailImages
{
    use Configurable;
    use Injectable;

    /**
     * Make the sizes that don't exist yet. The preview turns this off, because it doesn't write anything.
     */
    private static bool $generate = true;

    private const SHOWN = ['png', 'jpg', 'jpeg', 'gif'];

    /** Not in Outlook on Windows. */
    private const CONVERTED = ['webp', 'avif'];

    /**
     * Cut to a square of this many pixels on the screen.
     */
    public function square(mixed $image, int $size): DBFile|File|null
    {
        return $this->resize($image, 'Fill', 2 * $size, 2 * $size);
    }

    /**
     * The whole image, at most this size on the screen.
     */
    public function within(mixed $image, int $width, int $height): DBFile|File|null
    {
        return $this->resize($image, 'FitMax', 2 * $width, 2 * $height);
    }

    private function resize(mixed $image, string $method, int $width, int $height): DBFile|File|null
    {
        $isFile = $image instanceof File || $image instanceof DBFile;
        if (!$isFile || !$image->exists() || !$image->getIsImage()) {
            return null;
        }
        // Behind a login a customer sees nothing.
        if ($image->getVisibility() !== AssetStore::VISIBILITY_PUBLIC) {
            return null;
        }
        $extension = strtolower(File::get_file_extension((string) $image->getFilename()));
        $isConverted = in_array($extension, self::CONVERTED, true);
        if (!$isConverted && !in_array($extension, self::SHOWN, true)) {
            return null;
        }
        $generate = (bool) static::config()->get('generate');
        $resized = ($generate ? $image : $image->existingOnly())->$method($width, $height);
        if ($resized && $isConverted) {
            $resized = $resized->Convert('png');
        }

        return $resized ?: ($generate ? null : $image);
    }
}
