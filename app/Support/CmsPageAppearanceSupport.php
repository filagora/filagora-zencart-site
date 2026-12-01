<?php

namespace App\Support;

use Filagora\Cms\Contracts\PageAppearanceSupport;
use Filagora\Cms\Models\CmsPage;

/**
 * The pages whose templates draw the background and border choices: the standard page and Privacy,
 * which share the framed content area. Every other template lays itself out from its blocks and
 * ignores them, so the page form does not offer the choices there.
 */
class CmsPageAppearanceSupport implements PageAppearanceSupport
{
    private const VIEWS = ['cms.page', 'cms.templates.privacy'];

    public function __construct(private readonly CmsPageViewResolver $viewResolver) {}

    public function supportsAppearance(?string $slug, ?string $customRoute): bool
    {
        $page = new CmsPage(['slug' => (string) $slug, 'custom_route' => $customRoute]);

        return in_array($this->viewResolver->viewFor($page), self::VIEWS, true);
    }
}
