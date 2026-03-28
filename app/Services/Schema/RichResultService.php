<?php

namespace App\Services\Schema;

use App\Models\SchemaDetection;
use App\Models\SchemaProject;
use App\Models\SchemaRichResult;
use Illuminate\Support\Facades\Log;

class RichResultService
{
    /**
     * Map schema types to their Google rich result type names.
     */
    private const SCHEMA_TO_RICH_RESULT = [
        'FAQPage'        => 'faq_accordion',
        'Product'        => 'product_snippet',
        'BreadcrumbList' => 'breadcrumbs',
        'HowTo'          => 'how_to',
        'Event'          => 'event_snippet',
        'VideoObject'    => 'video_carousel',
        'Article'        => 'article_snippet',
    ];

    /**
     * Check rich result eligibility for all detections in a project.
     */
    public function checkProject(SchemaProject $project): void
    {
        $detections = $project->detections()->get();

        foreach ($detections as $detection) {
            try {
                $this->checkDetection($detection);
            } catch (\Throwable $e) {
                Log::error('Rich result check failed for detection', [
                    'detection_id' => $detection->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Check rich result eligibility for a single detection based on its schema type and validation status.
     */
    public function checkDetection(SchemaDetection $detection): void
    {
        $schemaType = $detection->schema_type;
        $richResultType = self::SCHEMA_TO_RICH_RESULT[$schemaType] ?? null;

        if (!$richResultType) {
            return;
        }

        $data = json_decode($detection->raw_json, true) ?? [];
        $isValid = (bool) $detection->is_valid;

        $result = match ($schemaType) {
            'FAQPage'        => $this->checkFaqEligibility($data, $isValid),
            'Product'        => $this->checkProductEligibility($data, $isValid),
            'BreadcrumbList' => $this->checkBreadcrumbEligibility($data, $isValid),
            'HowTo'          => $this->checkHowToEligibility($data, $isValid),
            'Event'          => $this->checkEventEligibility($data, $isValid),
            'VideoObject'    => $this->checkVideoEligibility($data, $isValid),
            'Article'        => $this->checkArticleEligibility($data, $isValid),
            default          => null,
        };

        if ($result === null) {
            return;
        }

        // Check for Review/AggregateRating eligibility as well
        $reviewResult = $this->checkReviewEligibility($data, $isValid);

        SchemaRichResult::updateOrCreate(
            [
                'project_id'      => $detection->project_id,
                'page_url'        => $detection->page_url,
                'schema_type'     => $schemaType,
                'rich_result_type' => $richResultType,
            ],
            [
                'is_eligible'         => $result['is_eligible'],
                'eligibility_reasons' => $result['reasons'],
                'checked_at'          => now(),
            ]
        );

        // If there's a review/rating component, store that as a separate rich result
        if ($reviewResult['is_eligible']) {
            SchemaRichResult::updateOrCreate(
                [
                    'project_id'      => $detection->project_id,
                    'page_url'        => $detection->page_url,
                    'schema_type'     => $schemaType,
                    'rich_result_type' => 'review_snippet',
                ],
                [
                    'is_eligible'         => $reviewResult['is_eligible'],
                    'eligibility_reasons' => $reviewResult['reasons'],
                    'checked_at'          => now(),
                ]
            );
        }

        // Update the detection's rich_result_eligible flag
        $detection->update([
            'rich_result_eligible' => $result['is_eligible'],
        ]);
    }

    /**
     * Check FAQ rich result eligibility.
     * Needs valid FAQPage with minimum 2 Q&A pairs.
     */
    private function checkFaqEligibility(array $data, bool $isValid): array
    {
        $reasons = [];

        if (!$isValid) {
            $reasons[] = 'Schema markup has validation errors';
            return ['is_eligible' => false, 'reasons' => $reasons];
        }

        $mainEntity = $data['mainEntity'] ?? [];

        if (!is_array($mainEntity) || count($mainEntity) < 2) {
            $reasons[] = 'FAQPage requires at least 2 Question-Answer pairs';
            return ['is_eligible' => false, 'reasons' => $reasons];
        }

        $validPairs = 0;
        foreach ($mainEntity as $item) {
            $type = $item['@type'] ?? '';
            if ($type === 'Question' && !empty($item['acceptedAnswer']['text'] ?? $item['acceptedAnswer']['@value'] ?? null)) {
                $validPairs++;
            }
        }

        if ($validPairs < 2) {
            $reasons[] = "Only {$validPairs} valid Q&A pair(s) found, minimum 2 required";
            return ['is_eligible' => false, 'reasons' => $reasons];
        }

        $reasons[] = "Valid FAQPage with {$validPairs} Q&A pairs";
        return ['is_eligible' => true, 'reasons' => $reasons];
    }

    /**
     * Check Product rich result eligibility.
     * Needs valid Product with offers OR aggregateRating.
     */
    private function checkProductEligibility(array $data, bool $isValid): array
    {
        $reasons = [];

        if (!$isValid) {
            $reasons[] = 'Schema markup has validation errors';
            return ['is_eligible' => false, 'reasons' => $reasons];
        }

        $hasOffers = !empty($data['offers']);
        $hasAggregateRating = !empty($data['aggregateRating']);

        if (!$hasOffers && !$hasAggregateRating) {
            $reasons[] = 'Product requires either offers or aggregateRating';
            return ['is_eligible' => false, 'reasons' => $reasons];
        }

        if ($hasOffers) {
            $reasons[] = 'Product has offers/pricing data';
        }
        if ($hasAggregateRating) {
            $reasons[] = 'Product has aggregate rating data';
        }

        return ['is_eligible' => true, 'reasons' => $reasons];
    }

    /**
     * Check BreadcrumbList rich result eligibility.
     * Needs valid BreadcrumbList with minimum 2 items.
     */
    private function checkBreadcrumbEligibility(array $data, bool $isValid): array
    {
        $reasons = [];

        if (!$isValid) {
            $reasons[] = 'Schema markup has validation errors';
            return ['is_eligible' => false, 'reasons' => $reasons];
        }

        $items = $data['itemListElement'] ?? [];

        if (!is_array($items) || count($items) < 2) {
            $reasons[] = 'BreadcrumbList requires at least 2 items';
            return ['is_eligible' => false, 'reasons' => $reasons];
        }

        $reasons[] = 'Valid BreadcrumbList with ' . count($items) . ' items';
        return ['is_eligible' => true, 'reasons' => $reasons];
    }

    /**
     * Check HowTo rich result eligibility.
     * Needs valid HowTo with steps.
     */
    private function checkHowToEligibility(array $data, bool $isValid): array
    {
        $reasons = [];

        if (!$isValid) {
            $reasons[] = 'Schema markup has validation errors';
            return ['is_eligible' => false, 'reasons' => $reasons];
        }

        $steps = $data['step'] ?? [];

        if (!is_array($steps) || count($steps) === 0) {
            $reasons[] = 'HowTo requires at least one step';
            return ['is_eligible' => false, 'reasons' => $reasons];
        }

        $reasons[] = 'Valid HowTo with ' . count($steps) . ' step(s)';
        return ['is_eligible' => true, 'reasons' => $reasons];
    }

    /**
     * Check Event rich result eligibility.
     * Needs valid Event with startDate.
     */
    private function checkEventEligibility(array $data, bool $isValid): array
    {
        $reasons = [];

        if (!$isValid) {
            $reasons[] = 'Schema markup has validation errors';
            return ['is_eligible' => false, 'reasons' => $reasons];
        }

        if (empty($data['startDate'])) {
            $reasons[] = 'Event requires a startDate';
            return ['is_eligible' => false, 'reasons' => $reasons];
        }

        $reasons[] = 'Valid Event with startDate';
        return ['is_eligible' => true, 'reasons' => $reasons];
    }

    /**
     * Check VideoObject rich result eligibility.
     * Needs valid VideoObject.
     */
    private function checkVideoEligibility(array $data, bool $isValid): array
    {
        $reasons = [];

        if (!$isValid) {
            $reasons[] = 'Schema markup has validation errors';
            return ['is_eligible' => false, 'reasons' => $reasons];
        }

        $hasName = !empty($data['name']);
        $hasDescription = !empty($data['description']);
        $hasThumbnail = !empty($data['thumbnailUrl']);

        if (!$hasName) {
            $reasons[] = 'VideoObject is missing a name';
            return ['is_eligible' => false, 'reasons' => $reasons];
        }

        $reasons[] = 'Valid VideoObject';
        if ($hasDescription) {
            $reasons[] = 'Has description';
        }
        if ($hasThumbnail) {
            $reasons[] = 'Has thumbnail URL';
        }

        return ['is_eligible' => true, 'reasons' => $reasons];
    }

    /**
     * Check Review/AggregateRating rich result eligibility.
     * Needs aggregateRating with ratingValue and reviewCount.
     */
    private function checkReviewEligibility(array $data, bool $isValid): array
    {
        $reasons = [];

        if (!$isValid) {
            $reasons[] = 'Schema markup has validation errors';
            return ['is_eligible' => false, 'reasons' => $reasons];
        }

        $aggregateRating = $data['aggregateRating'] ?? null;

        if (!is_array($aggregateRating)) {
            return ['is_eligible' => false, 'reasons' => ['No aggregateRating found']];
        }

        $hasRatingValue = !empty($aggregateRating['ratingValue']);
        $hasReviewCount = !empty($aggregateRating['reviewCount']);

        if (!$hasRatingValue || !$hasReviewCount) {
            $missing = [];
            if (!$hasRatingValue) {
                $missing[] = 'ratingValue';
            }
            if (!$hasReviewCount) {
                $missing[] = 'reviewCount';
            }
            $reasons[] = 'aggregateRating is missing: ' . implode(', ', $missing);
            return ['is_eligible' => false, 'reasons' => $reasons];
        }

        $reasons[] = "Has aggregateRating ({$aggregateRating['ratingValue']} from {$aggregateRating['reviewCount']} reviews)";
        return ['is_eligible' => true, 'reasons' => $reasons];
    }

    /**
     * Check Article rich result eligibility.
     * Needs valid Article schema.
     */
    private function checkArticleEligibility(array $data, bool $isValid): array
    {
        $reasons = [];

        if (!$isValid) {
            $reasons[] = 'Schema markup has validation errors';
            return ['is_eligible' => false, 'reasons' => $reasons];
        }

        $hasHeadline = !empty($data['headline']);
        $hasAuthor = !empty($data['author']);
        $hasDatePublished = !empty($data['datePublished']);

        if (!$hasHeadline) {
            $reasons[] = 'Article is missing headline';
            return ['is_eligible' => false, 'reasons' => $reasons];
        }

        $reasons[] = 'Valid Article with headline';
        if ($hasAuthor) {
            $reasons[] = 'Has author information';
        }
        if ($hasDatePublished) {
            $reasons[] = 'Has datePublished';
        }

        return ['is_eligible' => true, 'reasons' => $reasons];
    }
}
