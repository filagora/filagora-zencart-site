<?php

declare(strict_types=1);

/*
 * Only what this site words differently from `filagora-cms`; every other key comes from the package.
 */
return [
    'cms_page_form' => [
        // The site falls back to the page excerpt (App\Support\MetaDescription::forPage()), so it can say so.
        'seo_description_help' => "Optional. A summary search engines may show under the title. Leave blank to use the page excerpt. It doesn't directly affect ranking, but a good one can earn more clicks. Aim for 120–160 characters saying what the page offers and why to visit. Maximum :max.",
    ],
];
