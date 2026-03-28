<?php

namespace App\Services\LocalSeo;

use App\Models\LocalCitation;
use App\Models\LocalNapIssue;
use App\Models\LocalSeoProject;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NapConsistencyService
{
    /**
     * Built-in directory list for NAP checking.
     */
    public const DIRECTORIES = [
        ['name' => 'Google Business Profile', 'url' => 'https://www.google.com/maps', 'category' => 'general'],
        ['name' => 'Bing Places', 'url' => 'https://www.bingplaces.com', 'category' => 'general'],
        ['name' => 'Apple Maps', 'url' => 'https://mapsconnect.apple.com', 'category' => 'general'],
        ['name' => 'Facebook Business', 'url' => 'https://www.facebook.com', 'category' => 'general'],
        ['name' => 'Yelp', 'url' => 'https://www.yelp.com', 'category' => 'general'],
        ['name' => 'TripAdvisor', 'url' => 'https://www.tripadvisor.com', 'category' => 'hospitality'],
        ['name' => 'Foursquare', 'url' => 'https://foursquare.com', 'category' => 'general'],
        ['name' => 'Yellow Pages', 'url' => 'https://www.yellowpages.com', 'category' => 'general'],
        ['name' => 'White Pages', 'url' => 'https://www.whitepages.com', 'category' => 'general'],
        ['name' => 'BBB', 'url' => 'https://www.bbb.org', 'category' => 'general'],
        ['name' => 'Healthgrades', 'url' => 'https://www.healthgrades.com', 'category' => 'medical'],
        ['name' => 'Zocdoc', 'url' => 'https://www.zocdoc.com', 'category' => 'medical'],
        ['name' => 'Avvo', 'url' => 'https://www.avvo.com', 'category' => 'legal'],
        ['name' => 'FindLaw', 'url' => 'https://www.findlaw.com', 'category' => 'legal'],
        ['name' => 'Houzz', 'url' => 'https://www.houzz.com', 'category' => 'home_services'],
        ['name' => 'OpenTable', 'url' => 'https://www.opentable.com', 'category' => 'restaurant'],
        ['name' => 'Angi', 'url' => 'https://www.angi.com', 'category' => 'home_services'],
        ['name' => 'HomeAdvisor', 'url' => 'https://www.homeadvisor.com', 'category' => 'home_services'],
        ['name' => 'Booking.com', 'url' => 'https://www.booking.com', 'category' => 'hospitality'],
        ['name' => 'Zomato', 'url' => 'https://www.zomato.com', 'category' => 'restaurant'],
    ];

    /**
     * Run NAP consistency scan for a project.
     */
    public function scan(LocalSeoProject $project): array
    {
        $results = ['checked' => 0, 'consistent' => 0, 'inconsistent' => 0, 'missing' => 0];
        $relevantDirs = $this->getRelevantDirectories($project->primary_category);

        foreach ($relevantDirs as $dir) {
            $results['checked']++;

            // Check if citation already exists
            $citation = LocalCitation::updateOrCreate(
                ['project_id' => $project->id, 'directory_name' => $dir['name']],
                [
                    'directory_url' => $dir['url'],
                    'last_checked_at' => now(),
                ]
            );

            // Simulate NAP check (in production, this would scrape or use API)
            $napResult = $this->checkDirectoryNap($project, $dir);

            if ($napResult === null) {
                $citation->update(['nap_status' => 'missing']);
                $results['missing']++;
                continue;
            }

            $citation->update([
                'business_name' => $napResult['name'] ?? null,
                'address' => $napResult['address'] ?? null,
                'phone' => $napResult['phone'] ?? null,
                'website' => $napResult['website'] ?? null,
                'listing_url' => $napResult['listing_url'] ?? null,
            ]);

            // Compare NAP
            $issues = $this->compareNap($project, $citation, $napResult);

            if (empty($issues)) {
                $citation->update(['nap_status' => 'consistent']);
                $results['consistent']++;
            } else {
                $citation->update(['nap_status' => 'inconsistent', 'issues' => $issues]);
                $results['inconsistent']++;

                // Store individual issues
                foreach ($issues as $issue) {
                    LocalNapIssue::updateOrCreate(
                        [
                            'project_id' => $project->id,
                            'citation_id' => $citation->id,
                            'field_type' => $issue['field'],
                        ],
                        [
                            'our_value' => $issue['our_value'],
                            'found_value' => $issue['found_value'],
                            'directory_name' => $dir['name'],
                            'severity' => $issue['severity'],
                            'status' => 'open',
                        ]
                    );
                }
            }
        }

        return $results;
    }

    /**
     * Get relevant directories based on business category.
     */
    public function getRelevantDirectories(?string $category): array
    {
        $categoryLower = strtolower($category ?? '');
        $categoryMap = [
            'medical' => ['doctor', 'dentist', 'clinic', 'hospital', 'health', 'medical', 'physician'],
            'legal' => ['lawyer', 'attorney', 'law firm', 'legal'],
            'restaurant' => ['restaurant', 'food', 'dining', 'cafe', 'bar', 'bistro'],
            'hospitality' => ['hotel', 'motel', 'inn', 'resort', 'lodging', 'accommodation'],
            'home_services' => ['plumber', 'electrician', 'contractor', 'hvac', 'roofing', 'home'],
        ];

        $relevantCategories = ['general'];
        foreach ($categoryMap as $dirCategory => $keywords) {
            foreach ($keywords as $kw) {
                if (str_contains($categoryLower, $kw)) {
                    $relevantCategories[] = $dirCategory;
                    break;
                }
            }
        }

        return array_filter(self::DIRECTORIES, fn($d) => in_array($d['category'], $relevantCategories));
    }

    /**
     * Check NAP in a specific directory (placeholder for actual scraping).
     */
    private function checkDirectoryNap(LocalSeoProject $project, array $directory): ?array
    {
        // In production, this would use Guzzle to search the directory
        // For now, return null (missing) for most directories
        // The GBP profile is synced separately
        if ($directory['name'] === 'Google Business Profile') {
            $gbp = $project->gbpProfile;
            if ($gbp) {
                return [
                    'name' => $gbp->business_name,
                    'address' => $gbp->address,
                    'phone' => $gbp->phone,
                    'website' => $gbp->website,
                    'listing_url' => 'https://www.google.com/maps/place/?q=place_id:' . $gbp->gbp_place_id,
                ];
            }
        }

        return null;
    }

    /**
     * Compare found NAP against canonical NAP.
     */
    public function compareNap(LocalSeoProject $project, LocalCitation $citation, array $found): array
    {
        $issues = [];

        // Compare business name
        if (!empty($found['name']) && !$this->nameMatches($project->business_name, $found['name'])) {
            $issues[] = [
                'field' => 'name',
                'our_value' => $project->business_name,
                'found_value' => $found['name'],
                'severity' => 'warning',
            ];
        }

        // Compare address
        if (!empty($found['address']) && !$this->addressMatches($project->full_address, $found['address'])) {
            $issues[] = [
                'field' => 'address',
                'our_value' => $project->full_address,
                'found_value' => $found['address'],
                'severity' => 'critical',
            ];
        }

        // Compare phone
        if (!empty($found['phone']) && !$this->phoneMatches($project->primary_phone, $found['phone'])) {
            $issues[] = [
                'field' => 'phone',
                'our_value' => $project->primary_phone,
                'found_value' => $found['phone'],
                'severity' => 'critical',
            ];
        }

        // Compare website
        if (!empty($found['website']) && !$this->websiteMatches($project->website_url, $found['website'])) {
            $issues[] = [
                'field' => 'website',
                'our_value' => $project->website_url,
                'found_value' => $found['website'],
                'severity' => 'warning',
            ];
        }

        return $issues;
    }

    /**
     * Normalize and compare business names.
     */
    public function nameMatches(?string $canonical, ?string $found): bool
    {
        if (!$canonical || !$found) return true;
        $a = strtolower(trim(preg_replace('/[^a-zA-Z0-9\s]/', '', $canonical)));
        $b = strtolower(trim(preg_replace('/[^a-zA-Z0-9\s]/', '', $found)));
        return $a === $b || str_contains($a, $b) || str_contains($b, $a);
    }

    /**
     * Normalize and compare addresses.
     */
    public function addressMatches(?string $canonical, ?string $found): bool
    {
        if (!$canonical || !$found) return true;
        $a = $this->normalizeAddress($canonical);
        $b = $this->normalizeAddress($found);
        // Allow partial match (70%+ similar)
        similar_text($a, $b, $percent);
        return $percent >= 70;
    }

    /**
     * Normalize address for comparison.
     */
    private function normalizeAddress(string $address): string
    {
        $address = strtolower(trim($address));
        $replacements = [
            'street' => 'st', 'avenue' => 'ave', 'boulevard' => 'blvd',
            'drive' => 'dr', 'lane' => 'ln', 'road' => 'rd',
            'suite' => 'ste', 'apartment' => 'apt', 'floor' => 'fl',
            'building' => 'bldg', 'north' => 'n', 'south' => 's',
            'east' => 'e', 'west' => 'w', 'highway' => 'hwy',
            'parkway' => 'pkwy', 'place' => 'pl', 'court' => 'ct',
            'circle' => 'cir', 'terrace' => 'ter', 'square' => 'sq',
        ];
        foreach ($replacements as $full => $abbr) {
            $address = preg_replace('/\b' . $full . '\b/', $abbr, $address);
        }
        $address = preg_replace('/[^a-z0-9\s]/', '', $address);
        return preg_replace('/\s+/', ' ', $address);
    }

    /**
     * Normalize and compare phone numbers (digits only).
     */
    public function phoneMatches(?string $canonical, ?string $found): bool
    {
        if (!$canonical || !$found) return true;
        $a = preg_replace('/[^0-9]/', '', $canonical);
        $b = preg_replace('/[^0-9]/', '', $found);
        // Handle country code differences (e.g., 1-555-123-4567 vs 555-123-4567)
        if (strlen($a) > strlen($b)) {
            return str_ends_with($a, $b);
        }
        if (strlen($b) > strlen($a)) {
            return str_ends_with($b, $a);
        }
        return $a === $b;
    }

    /**
     * Normalize and compare websites.
     */
    public function websiteMatches(?string $canonical, ?string $found): bool
    {
        if (!$canonical || !$found) return true;
        $normalize = fn(string $url) => strtolower(rtrim(preg_replace('#^https?://(www\.)?#', '', $url), '/'));
        return $normalize($canonical) === $normalize($found);
    }

    /**
     * Calculate overall NAP consistency score 0-100.
     */
    public function calculateScore(LocalSeoProject $project): int
    {
        $total = $project->citations()->count();
        if ($total === 0) return 0;

        $consistent = $project->citations()->where('nap_status', 'consistent')->count();
        return (int) round(($consistent / $total) * 100);
    }
}
