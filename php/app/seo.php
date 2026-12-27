<?php
/** لایهٔ سئو: متاتگ‌ها، JSON-LD، sitemap */
function abs_url(string $path = '/'): string
{
    $s = settings();
    $base = rtrim((string)($s['site_url'] ?? ''), '/');
    if ($path === '') return $base . '/';
    if (preg_match('#^https?://#i', $path)) return $path;
    return $base . ($path[0] === '/' ? $path : '/' . $path);
}

function seo_build(array $o = []): array
{
    $s = settings();
    $siteName = $s['site_name'] ?? 'کوشا خودرو';
    $template = $s['seo_title_template'] ?? ('{title} | ' . $siteName);
    $maxDesc = (int)($s['seo_description_max'] ?? 160);

    $title = $o['seo_title'] ?? $o['title'] ?? $siteName;
    if (($o['useTemplate'] ?? true) && empty($o['seo_title'])) {
        $title = !empty($o['isHome'])
            ? ($o['title'] ?? ($siteName . ' | ' . ($s['site_tagline'] ?? '')))
            : str_replace('{title}', $o['title'] ?? '', $template);
    }

    $description = U::truncate($o['seo_description'] ?? $o['excerpt'] ?? $o['description'] ?? ($s['site_description'] ?? ''), $maxDesc);
    $image = $o['og_image'] ?? $o['image'] ?? ($s['default_og_image'] ?? '') ?: ($s['logo_url'] ?? '');
    $canonical = $o['canonical'] ?? abs_url($o['path'] ?? '/');
    $robots = $o['robots'] ?? (!empty($o['noindex']) ? 'noindex,follow' : ($s['robots_global'] ?? 'index,follow'));

    return [
        'title' => $title,
        'description' => $description,
        'keywords' => $o['seo_keywords'] ?? $o['keywords'] ?? '',
        'canonical' => $canonical,
        'image' => $image ? abs_url($image) : '',
        'robots' => $robots,
        'ogType' => $o['ogType'] ?? 'website',
        'siteName' => $siteName,
        'publishedTime' => $o['published_at'] ?? null,
        'updatedTime' => $o['updated_at'] ?? null,
        'jsonLd' => $o['jsonLd'] ?? [],
        'prev' => $o['prev'] ?? null,
        'next' => $o['next'] ?? null,
    ];
}

function org_jsonld(): array
{
    $s = settings();
    $data = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => $s['site_name'] ?? '',
        'alternateName' => 'Koosha Khodro',
        'url' => abs_url('/'),
        'description' => $s['site_description'] ?? '',
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => $s['address'] ?? '',
            'addressCountry' => 'IR',
        ],
        'contactPoint' => [[
            '@type' => 'ContactPoint',
            'telephone' => $s['phone'] ?? '',
            'contactType' => 'customer service',
            'areaServed' => 'IR',
            'availableLanguage' => ['fa'],
        ]],
    ];
    if (!empty($s['logo_url'])) $data['logo'] = abs_url($s['logo_url']);
    $sameAs = array_values(array_filter([
        $s['social_instagram'] ?? '', $s['social_telegram'] ?? '',
        $s['social_linkedin'] ?? '', $s['social_aparat'] ?? '',
    ]));
    if ($sameAs) $data['sameAs'] = $sameAs;
    return $data;
}

function breadcrumb_jsonld(array $items): array
{
    $out = [];
    foreach ($items as $i => $it) {
        $out[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $it['title'], 'item' => abs_url($it['path'])];
    }
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $out];
}

function article_jsonld(array $o): array
{
    $s = settings();
    $data = [
        '@context' => 'https://schema.org',
        '@type' => 'NewsArticle',
        'headline' => U::truncate($o['title'] ?? '', 110),
        'description' => U::truncate($o['excerpt'] ?? $o['body'] ?? '', 200),
        'mainEntityOfPage' => abs_url($o['path'] ?? '/'),
        'author' => ['@type' => 'Organization', 'name' => $s['site_name'] ?? ''],
        'publisher' => ['@type' => 'Organization', 'name' => $s['site_name'] ?? ''],
    ];
    if (!empty($o['published_at'])) {
        $data['datePublished'] = gmdate('c', strtotime(str_replace(' ', 'T', $o['published_at']) . 'Z'));
    }
    if (!empty($o['updated_at'])) {
        $data['dateModified'] = gmdate('c', strtotime(str_replace(' ', 'T', $o['updated_at']) . 'Z'));
    }
    if (!empty($o['image'])) $data['image'] = [abs_url($o['image'])];
    if (!empty($s['logo_url'])) {
        $data['publisher']['logo'] = ['@type' => 'ImageObject', 'url' => abs_url($s['logo_url'])];
    }
    return $data;
}

function product_jsonld(array $p, $image = null): array
{
    $data = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $p['name'] ?? '',
        'description' => U::truncate($p['short_desc'] ?? $p['body'] ?? '', 300),
        'brand' => ['@type' => 'Brand', 'name' => $p['model'] ?? 'Kia'],
        'category' => 'خودرو',
        'url' => abs_url('/products/' . ($p['slug'] ?? '')),
    ];
    if ($image) $data['image'] = [abs_url($image)];
    if (!empty($p['price'])) {
        $avail = ($p['status'] ?? '') === 'out' ? 'OutOfStock' : (($p['status'] ?? '') === 'soon' ? 'PreOrder' : 'InStock');
        $data['offers'] = [
            '@type' => 'Offer',
            'price' => (int)$p['price'],
            'priceCurrency' => 'IRR',
            'availability' => 'https://schema.org/' . $avail,
            'url' => abs_url('/products/' . ($p['slug'] ?? '')),
        ];
    }
    if (!empty($p['specs'])) {
        $props = [];
        foreach ($p['specs'] as $sp) {
            if (!empty($sp['label'])) $props[] = ['@type' => 'PropertyValue', 'name' => $sp['label'], 'value' => $sp['value'] ?? ''];
        }
        if ($props) $data['additionalProperty'] = $props;
    }
    return $data;
}
