<?php

namespace App\Services;

use Gemini\Laravel\Facades\Gemini;
use Exception;
use Illuminate\Support\Facades\Log;

class AIService
{
    private const MODEL = 'gemini-1.5-flash';

    /**
     * Generate a summary of document content.
     */
    public function summarizeDocument(string $content, int $maxTokens = 500): string
    {
        try {
            $response = Gemini::generativeModel(self::MODEL)->generateContent($content);
            return $response->text();
        } catch (Exception $e) {
            Log::error('AI Summarization failed: ' . $e->getMessage());
            return "AI summary temporarily unavailable. Please try again later.";
        }
    }

    /**
     * Chat about a document.
     */
    public function chat(string $message, ?string $documentContext = null): string
    {
        try {
            $systemPrompt = 'You are a helpful document assistant. Answer questions based on the provided document content.';
            if ($documentContext) {
                $context = substr($documentContext, 0, 3000);
                $systemPrompt .= "\n\nDocument content:\n" . $context;
            }
            $fullPrompt = $systemPrompt . "\n\nUser question: " . $message;
            $response = Gemini::generativeModel(self::MODEL)->generateContent($fullPrompt);
            return $response->text();
        } catch (Exception $e) {
            Log::error('AI Chat failed: ' . $e->getMessage());
            return "AI chat temporarily unavailable. Please try again later.";
        }
    }

    /**
     * Interpret natural language search query.
     */
    public function interpretSearchQuery(string $query): array
    {
        $prompt = "Parse the following search query into structured data. Return ONLY a valid JSON object with these fields: keywords (array of strings), category (string, one of: finance, legal, technical, medical, personal, other, or empty string), dateRange (object with from and to in YYYY-MM-DD, or null). Query: \"{$query}\"";
        try {
            $response = Gemini::generativeModel(self::MODEL)->generateContent($prompt);
            $json = trim($response->text());
            $json = preg_replace('/```json\s*|\s*```/', '', $json);
            $data = json_decode($json, true);
            return is_array($data) ? $data : ['keywords' => explode(' ', $query), 'category' => '', 'dateRange' => null];
        } catch (Exception $e) {
            Log::error('AI search interpretation failed: ' . $e->getMessage());
            return ['keywords' => explode(' ', $query), 'category' => '', 'dateRange' => null];
        }
    }

    /**
     * Recommend a category based on content.
     */
    public function recommendCategory(string $content): string
    {
        $prompt = "Classify the following document into exactly one category: finance, legal, technical, medical, personal, other. Return only the category name, nothing else.\n\n{$content}";
        try {
            $response = Gemini::generativeModel(self::MODEL)->generateContent($prompt);
            $category = trim($response->text());
            $valid = ['finance', 'legal', 'technical', 'medical', 'personal', 'other'];
            return in_array($category, $valid) ? $category : 'other';
        } catch (Exception $e) {
            Log::error('Category recommendation failed: ' . $e->getMessage());
            return 'other';
        }
    }

    /**
     * Generate tags (keywords) from content.
     */
    public function generateTags(string $content): array
    {
        $prompt = "Extract 3-5 relevant tags (keywords) from the following document. Return them as a JSON array of strings, e.g., [\"tag1\", \"tag2\"]. Do not include any extra text.\n\n{$content}";
        try {
            $response = Gemini::generativeModel(self::MODEL)->generateContent($prompt);
            $tags = trim($response->text());
            $tags = preg_replace('/```json\s*|\s*```/', '', $tags);
            $tagsArray = json_decode($tags, true);
            return is_array($tagsArray) ? array_slice($tagsArray, 0, 5) : [];
        } catch (Exception $e) {
            Log::error('Tag generation failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Extract key information as JSON.
     */
    public function extractKeyInfo(string $content): array
    {
        $prompt = "Extract key information from the following document. Return ONLY a valid JSON object with this structure: {\"title\": \"...\", \"date\": \"...\", \"author\": \"...\", \"category\": \"...\", \"tags\": [\"tag1\", \"tag2\"], \"risks\": [\"risk1\", \"risk2\"], \"actions\": [\"action1\", \"action2\"]}.\n\nDocument:\n{$content}";
        try {
            $response = Gemini::generativeModel(self::MODEL)->generateContent($prompt);
            $json = trim($response->text());
            $json = preg_replace('/```json\s*|\s*```/', '', $json);
            return json_decode($json, true) ?? [];
        } catch (Exception $e) {
            Log::error('Key extraction failed: ' . $e->getMessage());
            return [];
        }
    }
}