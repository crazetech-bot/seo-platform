<?php

namespace App\Services\Schema;

use App\Models\SchemaDetection;
use App\Models\SchemaProject;
use App\Models\SchemaValidation;
use Illuminate\Support\Facades\Log;

class SchemaValidatorService
{
    /**
     * Map of schema types to their validation method names.
     */
    private array $validatorMap = [
        'Article'        => 'validateArticle',
        'NewsArticle'    => 'validateArticle',
        'BlogPosting'    => 'validateArticle',
        'FAQPage'        => 'validateFAQPage',
        'Product'        => 'validateProduct',
        'LocalBusiness'  => 'validateLocalBusiness',
        'BreadcrumbList' => 'validateBreadcrumbList',
        'HowTo'          => 'validateHowTo',
        'Event'          => 'validateEvent',
        'VideoObject'    => 'validateVideoObject',
        'Organization'   => 'validateOrganization',
    ];

    /**
     * Validate a single schema detection against Google's structured data requirements.
     */
    public function validateDetection(SchemaDetection $detection): bool
    {
        try {
            $data = json_decode($detection->raw_json, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                SchemaValidation::create([
                    'detection_id' => $detection->id,
                    'rule'         => 'valid_json',
                    'status'       => 'fail',
                    'message'      => 'Invalid JSON: ' . json_last_error_msg(),
                    'field_path'   => '',
                    'expected'     => 'Valid JSON-LD',
                    'actual'       => substr($detection->raw_json ?? '', 0, 200),
                ]);

                $detection->update(['is_valid' => false]);

                return false;
            }

            // Determine schema type from data if not already set on detection
            $schemaType = $this->resolveSchemaType($data, $detection);

            if ($schemaType) {
                $detection->update(['schema_type' => $schemaType]);
            }

            // Clear previous validations
            $detection->validations()->delete();

            // Get the appropriate validator method
            $validatorMethod = $this->getValidator($schemaType);

            $results = [];

            if ($validatorMethod && method_exists($this, $validatorMethod)) {
                $results = $this->$validatorMethod($data);
            } else {
                // Unknown schema type — record a warning but don't fail
                $results[] = [
                    'rule'       => 'known_schema_type',
                    'status'     => 'warning',
                    'message'    => "No specific validation rules for schema type: {$schemaType}",
                    'field_path' => '@type',
                    'expected'   => 'Supported schema type',
                    'actual'     => $schemaType ?? 'unknown',
                ];
            }

            // Store each validation result
            $hasFailure = false;
            foreach ($results as $result) {
                SchemaValidation::create([
                    'detection_id' => $detection->id,
                    'rule'         => $result['rule'],
                    'status'       => $result['status'],
                    'message'      => $result['message'],
                    'field_path'   => $result['field_path'],
                    'expected'     => $result['expected'],
                    'actual'       => $result['actual'],
                ]);

                if ($result['status'] === 'fail') {
                    $hasFailure = true;
                }
            }

            $isValid = !$hasFailure;
            $detection->update(['is_valid' => $isValid]);

            return $isValid;
        } catch (\Throwable $e) {
            Log::error('Schema validation failed for detection #' . $detection->id, [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $detection->update(['is_valid' => false]);

            return false;
        }
    }

    /**
     * Validate all detections for a project.
     */
    public function validateProject(SchemaProject $project): void
    {
        $detections = $project->detections()->get();

        foreach ($detections as $detection) {
            $this->validateDetection($detection);
        }
    }

    /**
     * Map a schema type string to its validation method name.
     */
    public function getValidator(string $schemaType): ?string
    {
        return $this->validatorMap[$schemaType] ?? null;
    }

    /**
     * Resolve the schema type from the parsed JSON-LD data.
     */
    private function resolveSchemaType(array $data, SchemaDetection $detection): ?string
    {
        if (!empty($detection->schema_type)) {
            return $detection->schema_type;
        }

        $type = $data['@type'] ?? null;

        if (is_array($type)) {
            $type = $type[0] ?? null;
        }

        return $type;
    }

    // ---------------------------------------------------------------
    // Type-specific validation methods
    // ---------------------------------------------------------------

    /**
     * Validate Article / NewsArticle / BlogPosting schema.
     */
    private function validateArticle(array $data): array
    {
        $results = [];

        // Required fields
        $results[] = $this->checkRequired($data, 'headline', 'headline');
        $results[] = $this->checkRequired($data, 'author', 'author');
        $results[] = $this->checkRequired($data, 'datePublished', 'datePublished');
        $results[] = $this->checkRequired($data, 'image', 'image');

        // Recommended fields (warning)
        $results[] = $this->checkRecommended($data, 'dateModified', 'dateModified');
        $results[] = $this->checkRecommended($data, 'publisher', 'publisher');
        $results[] = $this->checkRecommended($data, 'description', 'description');

        // Headline length check
        if (isset($data['headline']) && is_string($data['headline'])) {
            $length = mb_strlen($data['headline']);
            $results[] = [
                'rule'       => 'headline_length',
                'status'     => $length < 110 ? 'pass' : 'fail',
                'message'    => $length < 110
                    ? 'Headline length is acceptable'
                    : "Headline exceeds 110 characters ({$length} chars)",
                'field_path' => 'headline',
                'expected'   => '< 110 characters',
                'actual'     => (string) $length . ' characters',
            ];
        }

        // datePublished ISO 8601 check
        if (isset($data['datePublished']) && is_string($data['datePublished'])) {
            $validDate = $this->isValidIso8601($data['datePublished']);
            $results[] = [
                'rule'       => 'datePublished_format',
                'status'     => $validDate ? 'pass' : 'fail',
                'message'    => $validDate
                    ? 'datePublished is valid ISO 8601'
                    : 'datePublished is not a valid ISO 8601 date',
                'field_path' => 'datePublished',
                'expected'   => 'ISO 8601 date format',
                'actual'     => $data['datePublished'],
            ];
        }

        return $results;
    }

    /**
     * Validate FAQPage schema.
     */
    private function validateFAQPage(array $data): array
    {
        $results = [];

        // Required: mainEntity array
        $results[] = $this->checkRequired($data, 'mainEntity', 'mainEntity');

        if (!isset($data['mainEntity']) || !is_array($data['mainEntity'])) {
            return $results;
        }

        $questions = $data['mainEntity'];
        $count = count($questions);

        // Minimum 2 questions
        $results[] = [
            'rule'       => 'faq_min_questions',
            'status'     => $count >= 2 ? 'pass' : 'fail',
            'message'    => $count >= 2
                ? "FAQ has {$count} questions"
                : "FAQ requires at least 2 questions, found {$count}",
            'field_path' => 'mainEntity',
            'expected'   => '>= 2 questions',
            'actual'     => (string) $count,
        ];

        // Validate each question
        foreach ($questions as $index => $question) {
            $path = "mainEntity[{$index}]";

            // @type must be Question
            $qType = $question['@type'] ?? null;
            $results[] = [
                'rule'       => 'faq_question_type',
                'status'     => $qType === 'Question' ? 'pass' : 'fail',
                'message'    => $qType === 'Question'
                    ? "Question {$index} has correct @type"
                    : "Question {$index} must have @type 'Question'",
                'field_path' => "{$path}.@type",
                'expected'   => 'Question',
                'actual'     => (string) ($qType ?? 'missing'),
            ];

            // name required
            $results[] = $this->checkRequired($question, 'name', "{$path}.name");

            // acceptedAnswer required
            $answer = $question['acceptedAnswer'] ?? null;
            if (!$answer || !is_array($answer)) {
                $results[] = [
                    'rule'       => 'faq_accepted_answer',
                    'status'     => 'fail',
                    'message'    => "Question {$index} is missing acceptedAnswer",
                    'field_path' => "{$path}.acceptedAnswer",
                    'expected'   => 'acceptedAnswer object',
                    'actual'     => 'missing',
                ];
            } else {
                $aType = $answer['@type'] ?? null;
                $results[] = [
                    'rule'       => 'faq_answer_type',
                    'status'     => $aType === 'Answer' ? 'pass' : 'fail',
                    'message'    => $aType === 'Answer'
                        ? "Answer {$index} has correct @type"
                        : "Answer {$index} must have @type 'Answer'",
                    'field_path' => "{$path}.acceptedAnswer.@type",
                    'expected'   => 'Answer',
                    'actual'     => (string) ($aType ?? 'missing'),
                ];

                $results[] = $this->checkRequired($answer, 'text', "{$path}.acceptedAnswer.text");
            }
        }

        return $results;
    }

    /**
     * Validate Product schema.
     */
    private function validateProduct(array $data): array
    {
        $results = [];

        // Required
        $results[] = $this->checkRequired($data, 'name', 'name');

        // Recommended
        $results[] = $this->checkRecommended($data, 'image', 'image');
        $results[] = $this->checkRecommended($data, 'description', 'description');
        $results[] = $this->checkRecommended($data, 'offers', 'offers');

        // If offers present, validate required sub-fields
        if (isset($data['offers'])) {
            $offers = $data['offers'];

            // Handle single offer or array of offers
            if (isset($offers['@type']) || isset($offers['price'])) {
                $offers = [$offers];
            }

            foreach ($offers as $index => $offer) {
                $path = is_array($data['offers']) && !isset($data['offers']['@type'])
                    ? "offers[{$index}]"
                    : 'offers';

                $results[] = $this->checkRequired($offer, 'price', "{$path}.price");
                $results[] = $this->checkRequired($offer, 'priceCurrency', "{$path}.priceCurrency");
                $results[] = $this->checkRequired($offer, 'availability', "{$path}.availability");
            }
        }

        return $results;
    }

    /**
     * Validate LocalBusiness schema.
     */
    private function validateLocalBusiness(array $data): array
    {
        $results = [];

        // Required
        $results[] = $this->checkRequired($data, 'name', 'name');
        $results[] = $this->checkRequired($data, 'address', 'address');

        // Address sub-fields
        if (isset($data['address']) && is_array($data['address'])) {
            $address = $data['address'];
            $results[] = $this->checkRequired($address, 'streetAddress', 'address.streetAddress');
            $results[] = $this->checkRequired($address, 'addressLocality', 'address.addressLocality');
            $results[] = $this->checkRequired($address, 'addressRegion', 'address.addressRegion');
            $results[] = $this->checkRequired($address, 'postalCode', 'address.postalCode');
        }

        return $results;
    }

    /**
     * Validate BreadcrumbList schema.
     */
    private function validateBreadcrumbList(array $data): array
    {
        $results = [];

        // Required: itemListElement array
        $results[] = $this->checkRequired($data, 'itemListElement', 'itemListElement');

        if (!isset($data['itemListElement']) || !is_array($data['itemListElement'])) {
            return $results;
        }

        $items = $data['itemListElement'];

        foreach ($items as $index => $item) {
            $path = "itemListElement[{$index}]";
            $expectedPosition = $index + 1;

            // position must be sequential starting from 1
            $actualPosition = $item['position'] ?? null;
            $results[] = [
                'rule'       => 'breadcrumb_position',
                'status'     => (int) $actualPosition === $expectedPosition ? 'pass' : 'fail',
                'message'    => (int) $actualPosition === $expectedPosition
                    ? "Breadcrumb {$index} has correct position"
                    : "Breadcrumb {$index} position should be {$expectedPosition}",
                'field_path' => "{$path}.position",
                'expected'   => (string) $expectedPosition,
                'actual'     => (string) ($actualPosition ?? 'missing'),
            ];

            $results[] = $this->checkRequired($item, 'name', "{$path}.name");
            $results[] = $this->checkRequired($item, 'item', "{$path}.item");
        }

        return $results;
    }

    /**
     * Validate HowTo schema.
     */
    private function validateHowTo(array $data): array
    {
        $results = [];

        // Required
        $results[] = $this->checkRequired($data, 'name', 'name');
        $results[] = $this->checkRequired($data, 'step', 'step');

        if (!isset($data['step']) || !is_array($data['step'])) {
            return $results;
        }

        foreach ($data['step'] as $index => $step) {
            $path = "step[{$index}]";
            $results[] = $this->checkRequired($step, 'text', "{$path}.text");
        }

        return $results;
    }

    /**
     * Validate Event schema.
     */
    private function validateEvent(array $data): array
    {
        $results = [];

        $results[] = $this->checkRequired($data, 'name', 'name');
        $results[] = $this->checkRequired($data, 'startDate', 'startDate');
        $results[] = $this->checkRequired($data, 'location', 'location');

        return $results;
    }

    /**
     * Validate VideoObject schema.
     */
    private function validateVideoObject(array $data): array
    {
        $results = [];

        $results[] = $this->checkRequired($data, 'name', 'name');
        $results[] = $this->checkRequired($data, 'description', 'description');
        $results[] = $this->checkRequired($data, 'thumbnailUrl', 'thumbnailUrl');
        $results[] = $this->checkRequired($data, 'uploadDate', 'uploadDate');

        return $results;
    }

    /**
     * Validate Organization schema.
     */
    private function validateOrganization(array $data): array
    {
        $results = [];

        // Required
        $results[] = $this->checkRequired($data, 'name', 'name');
        $results[] = $this->checkRequired($data, 'url', 'url');

        // Recommended
        $results[] = $this->checkRecommended($data, 'logo', 'logo');
        $results[] = $this->checkRecommended($data, 'sameAs', 'sameAs');

        return $results;
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    /**
     * Check that a required field is present and non-empty.
     */
    private function checkRequired(array $data, string $field, string $fieldPath): array
    {
        $present = isset($data[$field]) && $data[$field] !== '' && $data[$field] !== [];

        return [
            'rule'       => "required_{$field}",
            'status'     => $present ? 'pass' : 'fail',
            'message'    => $present
                ? "{$field} is present"
                : "{$field} is required but missing",
            'field_path' => $fieldPath,
            'expected'   => 'present',
            'actual'     => $present ? 'present' : 'missing',
        ];
    }

    /**
     * Check that a recommended field is present (warning only).
     */
    private function checkRecommended(array $data, string $field, string $fieldPath): array
    {
        $present = isset($data[$field]) && $data[$field] !== '' && $data[$field] !== [];

        return [
            'rule'       => "recommended_{$field}",
            'status'     => $present ? 'pass' : 'warning',
            'message'    => $present
                ? "{$field} is present"
                : "{$field} is recommended but missing",
            'field_path' => $fieldPath,
            'expected'   => 'present (recommended)',
            'actual'     => $present ? 'present' : 'missing',
        ];
    }

    /**
     * Check if a string is a valid ISO 8601 date.
     */
    private function isValidIso8601(string $date): bool
    {
        // Try standard ISO 8601 patterns
        $formats = [
            'Y-m-d',
            'Y-m-d\TH:i:s',
            'Y-m-d\TH:i:sP',
            'Y-m-d\TH:i:s.uP',
            'Y-m-d\TH:i:s\Z',
            'Y-m-d\TH:i:s.u\Z',
        ];

        foreach ($formats as $format) {
            $parsed = \DateTime::createFromFormat($format, $date);
            if ($parsed && $parsed->format($format) === $date) {
                return true;
            }
        }

        // Fallback: try strtotime for other valid date strings
        return strtotime($date) !== false;
    }
}
