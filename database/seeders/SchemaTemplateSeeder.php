<?php

namespace Database\Seeders;

use App\Models\SchemaTemplate;
use Illuminate\Database\Seeder;

class SchemaTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'name' => 'Blog Article',
                'schema_type' => 'Article',
                'description' => 'Standard blog post or news article schema. Enables rich results in Google Search and Google News.',
                'template_json' => [
                    '@context' => 'https://schema.org',
                    '@type' => 'Article',
                    'headline' => '{{page_title}}',
                    'author' => ['@type' => 'Person', 'name' => '{{author_name}}'],
                    'publisher' => [
                        '@type' => 'Organization',
                        'name' => '{{site_name}}',
                        'logo' => ['@type' => 'ImageObject', 'url' => '{{logo_url}}'],
                    ],
                    'datePublished' => '{{publish_date}}',
                    'dateModified' => '{{modified_date}}',
                    'image' => '{{featured_image}}',
                    'description' => '{{meta_description}}',
                ],
                'variables' => [
                    ['key' => 'page_title', 'label' => 'Article Title', 'type' => 'text'],
                    ['key' => 'author_name', 'label' => 'Author Name', 'type' => 'text'],
                    ['key' => 'site_name', 'label' => 'Site Name', 'type' => 'text'],
                    ['key' => 'logo_url', 'label' => 'Logo URL', 'type' => 'url'],
                    ['key' => 'publish_date', 'label' => 'Publish Date', 'type' => 'date'],
                    ['key' => 'modified_date', 'label' => 'Modified Date', 'type' => 'date'],
                    ['key' => 'featured_image', 'label' => 'Featured Image URL', 'type' => 'url'],
                    ['key' => 'meta_description', 'label' => 'Description', 'type' => 'textarea'],
                ],
            ],
            [
                'name' => 'FAQ Page',
                'schema_type' => 'FAQPage',
                'description' => 'FAQ page with question-answer pairs. Enables FAQ accordion rich result in Google SERP.',
                'template_json' => [
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    'mainEntity' => [
                        ['@type' => 'Question', 'name' => '{{question_1}}', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => '{{answer_1}}']],
                        ['@type' => 'Question', 'name' => '{{question_2}}', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => '{{answer_2}}']],
                        ['@type' => 'Question', 'name' => '{{question_3}}', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => '{{answer_3}}']],
                    ],
                ],
                'variables' => [
                    ['key' => 'question_1', 'label' => 'Question 1', 'type' => 'text'],
                    ['key' => 'answer_1', 'label' => 'Answer 1', 'type' => 'textarea'],
                    ['key' => 'question_2', 'label' => 'Question 2', 'type' => 'text'],
                    ['key' => 'answer_2', 'label' => 'Answer 2', 'type' => 'textarea'],
                    ['key' => 'question_3', 'label' => 'Question 3', 'type' => 'text'],
                    ['key' => 'answer_3', 'label' => 'Answer 3', 'type' => 'textarea'],
                ],
            ],
            [
                'name' => 'Local Business',
                'schema_type' => 'LocalBusiness',
                'description' => 'Local business with address, phone, and opening hours. Essential for local SEO.',
                'template_json' => [
                    '@context' => 'https://schema.org',
                    '@type' => 'LocalBusiness',
                    'name' => '{{business_name}}',
                    'url' => '{{website_url}}',
                    'telephone' => '{{business_phone}}',
                    'image' => '{{logo_url}}',
                    'address' => [
                        '@type' => 'PostalAddress',
                        'streetAddress' => '{{street_address}}',
                        'addressLocality' => '{{city}}',
                        'addressRegion' => '{{state}}',
                        'postalCode' => '{{postal_code}}',
                        'addressCountry' => '{{country}}',
                    ],
                    'openingHours' => '{{opening_hours}}',
                ],
                'variables' => [
                    ['key' => 'business_name', 'label' => 'Business Name', 'type' => 'text'],
                    ['key' => 'website_url', 'label' => 'Website URL', 'type' => 'url'],
                    ['key' => 'business_phone', 'label' => 'Phone Number', 'type' => 'text'],
                    ['key' => 'logo_url', 'label' => 'Logo/Image URL', 'type' => 'url'],
                    ['key' => 'street_address', 'label' => 'Street Address', 'type' => 'text'],
                    ['key' => 'city', 'label' => 'City', 'type' => 'text'],
                    ['key' => 'state', 'label' => 'State/Region', 'type' => 'text'],
                    ['key' => 'postal_code', 'label' => 'Postal Code', 'type' => 'text'],
                    ['key' => 'country', 'label' => 'Country', 'type' => 'text'],
                    ['key' => 'opening_hours', 'label' => 'Opening Hours (e.g. Mo-Fr 09:00-17:00)', 'type' => 'text'],
                ],
            ],
            [
                'name' => 'E-commerce Product',
                'schema_type' => 'Product',
                'description' => 'Product page with price, availability, and reviews. Enables product snippet in SERP.',
                'template_json' => [
                    '@context' => 'https://schema.org',
                    '@type' => 'Product',
                    'name' => '{{product_name}}',
                    'image' => '{{product_image}}',
                    'description' => '{{product_description}}',
                    'sku' => '{{sku}}',
                    'brand' => ['@type' => 'Brand', 'name' => '{{brand_name}}'],
                    'offers' => [
                        '@type' => 'Offer',
                        'price' => '{{price}}',
                        'priceCurrency' => '{{currency}}',
                        'availability' => 'https://schema.org/{{availability}}',
                        'url' => '{{product_url}}',
                    ],
                ],
                'variables' => [
                    ['key' => 'product_name', 'label' => 'Product Name', 'type' => 'text'],
                    ['key' => 'product_image', 'label' => 'Product Image URL', 'type' => 'url'],
                    ['key' => 'product_description', 'label' => 'Description', 'type' => 'textarea'],
                    ['key' => 'sku', 'label' => 'SKU', 'type' => 'text'],
                    ['key' => 'brand_name', 'label' => 'Brand Name', 'type' => 'text'],
                    ['key' => 'price', 'label' => 'Price', 'type' => 'text'],
                    ['key' => 'currency', 'label' => 'Currency (e.g. MYR, USD)', 'type' => 'text'],
                    ['key' => 'availability', 'label' => 'Availability (InStock/OutOfStock)', 'type' => 'text'],
                    ['key' => 'product_url', 'label' => 'Product Page URL', 'type' => 'url'],
                ],
            ],
            [
                'name' => 'Event',
                'schema_type' => 'Event',
                'description' => 'Event with date, location, and ticket info. Enables event rich card in SERP.',
                'template_json' => [
                    '@context' => 'https://schema.org',
                    '@type' => 'Event',
                    'name' => '{{event_name}}',
                    'description' => '{{event_description}}',
                    'startDate' => '{{start_date}}',
                    'endDate' => '{{end_date}}',
                    'location' => [
                        '@type' => 'Place',
                        'name' => '{{venue_name}}',
                        'address' => ['@type' => 'PostalAddress', 'streetAddress' => '{{venue_address}}', 'addressLocality' => '{{venue_city}}'],
                    ],
                    'image' => '{{event_image}}',
                    'organizer' => ['@type' => 'Organization', 'name' => '{{organizer_name}}', 'url' => '{{organizer_url}}'],
                ],
                'variables' => [
                    ['key' => 'event_name', 'label' => 'Event Name', 'type' => 'text'],
                    ['key' => 'event_description', 'label' => 'Description', 'type' => 'textarea'],
                    ['key' => 'start_date', 'label' => 'Start Date', 'type' => 'date'],
                    ['key' => 'end_date', 'label' => 'End Date', 'type' => 'date'],
                    ['key' => 'venue_name', 'label' => 'Venue Name', 'type' => 'text'],
                    ['key' => 'venue_address', 'label' => 'Venue Address', 'type' => 'text'],
                    ['key' => 'venue_city', 'label' => 'Venue City', 'type' => 'text'],
                    ['key' => 'event_image', 'label' => 'Event Image URL', 'type' => 'url'],
                    ['key' => 'organizer_name', 'label' => 'Organizer Name', 'type' => 'text'],
                    ['key' => 'organizer_url', 'label' => 'Organizer URL', 'type' => 'url'],
                ],
            ],
            [
                'name' => 'How-To Guide',
                'schema_type' => 'HowTo',
                'description' => 'Step-by-step guide or tutorial. Enables how-to rich result with numbered steps.',
                'template_json' => [
                    '@context' => 'https://schema.org',
                    '@type' => 'HowTo',
                    'name' => '{{guide_title}}',
                    'description' => '{{guide_description}}',
                    'totalTime' => '{{total_time}}',
                    'step' => [
                        ['@type' => 'HowToStep', 'name' => '{{step_1_title}}', 'text' => '{{step_1_text}}'],
                        ['@type' => 'HowToStep', 'name' => '{{step_2_title}}', 'text' => '{{step_2_text}}'],
                        ['@type' => 'HowToStep', 'name' => '{{step_3_title}}', 'text' => '{{step_3_text}}'],
                    ],
                ],
                'variables' => [
                    ['key' => 'guide_title', 'label' => 'Guide Title', 'type' => 'text'],
                    ['key' => 'guide_description', 'label' => 'Description', 'type' => 'textarea'],
                    ['key' => 'total_time', 'label' => 'Total Time (e.g. PT30M)', 'type' => 'text'],
                    ['key' => 'step_1_title', 'label' => 'Step 1 Title', 'type' => 'text'],
                    ['key' => 'step_1_text', 'label' => 'Step 1 Instructions', 'type' => 'textarea'],
                    ['key' => 'step_2_title', 'label' => 'Step 2 Title', 'type' => 'text'],
                    ['key' => 'step_2_text', 'label' => 'Step 2 Instructions', 'type' => 'textarea'],
                    ['key' => 'step_3_title', 'label' => 'Step 3 Title', 'type' => 'text'],
                    ['key' => 'step_3_text', 'label' => 'Step 3 Instructions', 'type' => 'textarea'],
                ],
            ],
            [
                'name' => 'Organization + Website',
                'schema_type' => 'Organization',
                'description' => 'Homepage organization and website schema. Essential for brand knowledge panel.',
                'template_json' => [
                    '@context' => 'https://schema.org',
                    '@graph' => [
                        [
                            '@type' => 'Organization',
                            'name' => '{{site_name}}',
                            'url' => '{{website_url}}',
                            'logo' => '{{logo_url}}',
                            'sameAs' => ['{{facebook_url}}', '{{twitter_url}}', '{{linkedin_url}}'],
                        ],
                        [
                            '@type' => 'WebSite',
                            'name' => '{{site_name}}',
                            'url' => '{{website_url}}',
                            'potentialAction' => [
                                '@type' => 'SearchAction',
                                'target' => '{{website_url}}/search?q={search_term_string}',
                                'query-input' => 'required name=search_term_string',
                            ],
                        ],
                    ],
                ],
                'variables' => [
                    ['key' => 'site_name', 'label' => 'Site Name', 'type' => 'text'],
                    ['key' => 'website_url', 'label' => 'Website URL', 'type' => 'url'],
                    ['key' => 'logo_url', 'label' => 'Logo URL', 'type' => 'url'],
                    ['key' => 'facebook_url', 'label' => 'Facebook URL', 'type' => 'url'],
                    ['key' => 'twitter_url', 'label' => 'Twitter/X URL', 'type' => 'url'],
                    ['key' => 'linkedin_url', 'label' => 'LinkedIn URL', 'type' => 'url'],
                ],
            ],
            [
                'name' => 'Breadcrumb Navigation',
                'schema_type' => 'BreadcrumbList',
                'description' => 'Breadcrumb trail for any page. Enables breadcrumb rich result in SERP.',
                'template_json' => [
                    '@context' => 'https://schema.org',
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => '{{crumb_1_name}}', 'item' => '{{crumb_1_url}}'],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => '{{crumb_2_name}}', 'item' => '{{crumb_2_url}}'],
                        ['@type' => 'ListItem', 'position' => 3, 'name' => '{{crumb_3_name}}', 'item' => '{{crumb_3_url}}'],
                    ],
                ],
                'variables' => [
                    ['key' => 'crumb_1_name', 'label' => 'Level 1 Name (e.g. Home)', 'type' => 'text'],
                    ['key' => 'crumb_1_url', 'label' => 'Level 1 URL', 'type' => 'url'],
                    ['key' => 'crumb_2_name', 'label' => 'Level 2 Name', 'type' => 'text'],
                    ['key' => 'crumb_2_url', 'label' => 'Level 2 URL', 'type' => 'url'],
                    ['key' => 'crumb_3_name', 'label' => 'Level 3 Name (current page)', 'type' => 'text'],
                    ['key' => 'crumb_3_url', 'label' => 'Level 3 URL', 'type' => 'url'],
                ],
            ],
            [
                'name' => 'Video',
                'schema_type' => 'VideoObject',
                'description' => 'Video content with metadata. Enables video carousel and rich result in SERP.',
                'template_json' => [
                    '@context' => 'https://schema.org',
                    '@type' => 'VideoObject',
                    'name' => '{{video_title}}',
                    'description' => '{{video_description}}',
                    'thumbnailUrl' => '{{thumbnail_url}}',
                    'uploadDate' => '{{upload_date}}',
                    'duration' => '{{duration}}',
                    'contentUrl' => '{{video_url}}',
                    'embedUrl' => '{{embed_url}}',
                ],
                'variables' => [
                    ['key' => 'video_title', 'label' => 'Video Title', 'type' => 'text'],
                    ['key' => 'video_description', 'label' => 'Description', 'type' => 'textarea'],
                    ['key' => 'thumbnail_url', 'label' => 'Thumbnail URL', 'type' => 'url'],
                    ['key' => 'upload_date', 'label' => 'Upload Date', 'type' => 'date'],
                    ['key' => 'duration', 'label' => 'Duration (e.g. PT5M30S)', 'type' => 'text'],
                    ['key' => 'video_url', 'label' => 'Video File URL', 'type' => 'url'],
                    ['key' => 'embed_url', 'label' => 'Embed URL', 'type' => 'url'],
                ],
            ],
            [
                'name' => 'Course',
                'schema_type' => 'Course',
                'description' => 'Online course or training program. Enables course rich result in Google Search.',
                'template_json' => [
                    '@context' => 'https://schema.org',
                    '@type' => 'Course',
                    'name' => '{{course_name}}',
                    'description' => '{{course_description}}',
                    'provider' => ['@type' => 'Organization', 'name' => '{{provider_name}}', 'sameAs' => '{{provider_url}}'],
                ],
                'variables' => [
                    ['key' => 'course_name', 'label' => 'Course Name', 'type' => 'text'],
                    ['key' => 'course_description', 'label' => 'Description', 'type' => 'textarea'],
                    ['key' => 'provider_name', 'label' => 'Provider Name', 'type' => 'text'],
                    ['key' => 'provider_url', 'label' => 'Provider URL', 'type' => 'url'],
                ],
            ],
        ];

        foreach ($templates as $tpl) {
            SchemaTemplate::updateOrCreate(
                ['name' => $tpl['name'], 'is_global' => true],
                [
                    'user_id' => null,
                    'project_id' => null,
                    'schema_type' => $tpl['schema_type'],
                    'template_json' => $tpl['template_json'],
                    'description' => $tpl['description'],
                    'variables' => $tpl['variables'],
                    'is_global' => true,
                ]
            );
        }
    }
}
