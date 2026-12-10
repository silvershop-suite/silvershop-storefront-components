<?php

declare(strict_types=1);

// silvershop-suite/order-confirmation 1.2 installs its own tests too, with a Page class. The bootstrap of
// silverstripe/cms also makes one, and Silverstripe refuses two: leave that module's tests out.
$tests = dirname(__DIR__) . '/vendor/silvershop-suite/order-confirmation/tests';
if (is_dir($tests) && !is_file($tests . '/_manifest_exclude')) {
    touch($tests . '/_manifest_exclude');
}

require dirname(__DIR__) . '/vendor/silverstripe/cms/tests/bootstrap.php';
