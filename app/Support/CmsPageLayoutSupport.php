<?php

namespace App\Support;

use Filagora\Cms\Contracts\PageLayoutSupport;

/**
 * The page form offers a Page layout choice: some addresses (home, about, download, donate, services,
 * privacy) draw a layout of their own, and a page set to Framed is drawn as the standard page there.
 */
class CmsPageLayoutSupport implements PageLayoutSupport
{
    public function offersLayoutChoice(): bool
    {
        return true;
    }
}
