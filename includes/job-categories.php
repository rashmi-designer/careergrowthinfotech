<?php

declare(strict_types=1);

if (!function_exists('cg_job_categories')) {
    function cg_job_categories(): array
    {
        return [
            'IT & Software' => ['icon' => 'bi-laptop', 'description' => 'Explore software, web, development and technology-related opportunities.'],
            'Sales & Marketing' => ['icon' => 'bi-megaphone', 'description' => 'Discover opportunities in sales, marketing, business development and advertising.'],
            'Human Resources' => ['icon' => 'bi-person-badge', 'description' => 'Explore HR, recruitment, talent acquisition and people-focused roles.'],
            'Finance & Accounting' => ['icon' => 'bi-calculator', 'description' => 'Find opportunities in accounting, finance, banking and related functions.'],
            'Engineering' => ['icon' => 'bi-gear-wide-connected', 'description' => 'Explore technical and engineering opportunities across different industries.'],
            'Customer Support' => ['icon' => 'bi-headset', 'description' => 'Discover customer service, support and client relationship opportunities.'],
            'Operations & Management' => ['icon' => 'bi-diagram-3', 'description' => 'Explore operations, administration, coordination and management roles.'],
            'Other Opportunities' => ['icon' => 'bi-grid', 'description' => 'Explore additional career opportunities across diverse professional fields.'],
            'Data Science & Analytics' => ['icon' => 'bi-bar-chart-line', 'description' => 'Explore data science, analytics, machine learning and reporting roles.'],
            'Digital Marketing' => ['icon' => 'bi-broadcast', 'description' => 'Discover digital campaigns, SEO, social media and growth marketing roles.'],
            'Business Analyst' => ['icon' => 'bi-clipboard-data', 'description' => 'Explore business analysis, requirements and process improvement opportunities.'],
            'Banking & Insurance' => ['icon' => 'bi-bank', 'description' => 'Find banking, insurance, underwriting and financial service roles.'],
            'Healthcare & Medical' => ['icon' => 'bi-hospital', 'description' => 'Explore healthcare, medical, clinical and patient support opportunities.'],
            'Logistics & Supply Chain' => ['icon' => 'bi-box-seam', 'description' => 'Discover logistics, procurement, warehousing and supply chain roles.'],
            'Education & Training' => ['icon' => 'bi-mortarboard', 'description' => 'Explore teaching, academic and professional training opportunities.'],
            'Design & Creative' => ['icon' => 'bi-palette', 'description' => 'Find graphic, product, UI/UX and creative design opportunities.'],
            'Legal & Compliance' => ['icon' => 'bi-shield-check', 'description' => 'Explore legal, regulatory, compliance and governance roles.'],
            'Architecture & Construction' => ['icon' => 'bi-building', 'description' => 'Discover architecture, civil engineering and construction opportunities.'],
            'Food & FMCG' => ['icon' => 'bi-basket', 'description' => 'Explore food production, FMCG, beverage and consumer goods opportunities.'],
        ];
    }
}

if (!function_exists('cg_job_category_names')) {
    function cg_job_category_names(): array
    {
        return array_keys(cg_job_categories());
    }
}

if (!function_exists('cg_is_valid_job_category')) {
    function cg_is_valid_job_category(string $category): bool
    {
        return in_array($category, cg_job_category_names(), true);
    }
}
