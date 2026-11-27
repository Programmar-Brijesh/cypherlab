<?php

namespace App\Services\Articles;

interface ArticleDefinitionInterface
{
    /**
     * Retrieve structured article metadata, SEO attributes, and comprehensive HTML body.
     *
     * @return array{
     *     title: string,
     *     slug: string,
     *     excerpt: string,
     *     seo_title: string,
     *     meta_description: string,
     *     keywords: string,
     *     category_slug: string,
     *     canonical_url: string,
     *     html: string
     * }
     */
    public function get(): array;
}
