<?php

namespace App\Services;

use App\Models\KnowledgeBase;

class RAGService
{
    /**
     * Search for relevant content using PostgreSQL full-text search (tsvector).
     * Falls back to LIKE search if no results found via FTS.
     */
    public function searchContext(string $query, ?int $userId = null): string
    {
        $baseQuery = KnowledgeBase::query();

        if ($userId) {
            $baseQuery->forUser($userId);
        }

        // Primary: PostgreSQL full-text search
        $relevantDocs = (clone $baseQuery)
            ->whereRaw("search_vector @@ plainto_tsquery('indonesian', ?)", [$query])
            ->orderByRaw("ts_rank(search_vector, plainto_tsquery('indonesian', ?)) DESC", [$query])
            ->limit(3)
            ->get();

        // Fallback: LIKE search
        if ($relevantDocs->isEmpty()) {
            $keywords = array_filter(explode(' ', $query), fn($w) => strlen($w) > 2);

            if (!empty($keywords)) {
                $relevantDocs = (clone $baseQuery)
                    ->where(function ($q) use ($keywords) {
                        foreach ($keywords as $keyword) {
                            $q->orWhere('title', 'ilike', "%{$keyword}%")
                              ->orWhere('content', 'ilike', "%{$keyword}%");
                        }
                    })
                    ->limit(3)
                    ->get();
            }
        }

        if ($relevantDocs->isEmpty()) {
            return "No specific information found in the knowledge base.";
        }

        $context = "Relevant information found:\n";
        foreach ($relevantDocs as $doc) {
            $context .= "- {$doc->title}: {$doc->content}\n";
        }

        return $context;
    }
}
