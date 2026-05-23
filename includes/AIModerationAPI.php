<?php
/**
 * AI Content Moderation API Integration
 * Free API: AI Text Moderation & Sentiment Analyzer
 */

class AIModerationAPI
{
    private $apiKey;
    private $apiHost = 'ai-text-moderation-sentiment-analyzer.p.rapidapi.com';
    private $useAPI = true;

    public function __construct()
    {
        // GET YOUR FREE API KEY FROM: https://rapidapi.com/ai-content-detector-ai-content-detector-default/api/ai-text-moderation-sentiment-analyzer
        // Add your RapidAPI key here (500 requests/month free)
        $this->apiKey = '74b1661c02msh181a4f0431e3ee1p1045e1jsn0138cb6af0a4'; // <-- PASTE YOUR API KEY HERE

        if (empty($this->apiKey)) {
            $this->useAPI = false;
            error_log("AI Moderation API: No API key provided, using local detection only");
        }
    }

    /**
     * Analyze text for harmful content
     */
    public function analyzeText($text, $sensitivity = 'normal')
    {
        $textToAnalyze = strlen($text) > 4000 ? substr($text, 0, 4000) : $text;

        $result = [
            'success' => false,
            'flagged' => false,
            'moderation_categories' => [],
            'violations' => [],
            'risk_score' => 0,
            'severity' => 'low',
            'confidence' => 0,
            'evidence_spans' => [],
            'error' => null,
            'source' => 'local'
        ];

        if ($this->useAPI) {
            $apiResult = $this->callModerationAPI($textToAnalyze, $sensitivity);
            if ($apiResult['success']) {
                $result = $this->normalizeAPIResponse($apiResult);
                $result['source'] = 'api';
                return $result;
            }
            error_log("API call failed: " . ($apiResult['error'] ?? 'Unknown error'));
        }

        return $this->localAnalysis($text);
    }

    private function callModerationAPI($text, $sensitivity)
    {
        $curl = curl_init();

        $postData = json_encode([
            'text' => $text,
            'sensitivity' => $sensitivity,
            'return_spans' => true
        ]);

        curl_setopt_array($curl, [
            CURLOPT_URL => "https://{$this->apiHost}/moderate.php",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                "X-RapidAPI-Key: {$this->apiKey}",
                "X-RapidAPI-Host: {$this->apiHost}"
            ],
        ]);

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        if ($curlError) {
            return ['success' => false, 'error' => "CURL Error: $curlError"];
        }

        if ($httpCode !== 200) {
            return ['success' => false, 'error' => "HTTP $httpCode"];
        }

        $data = json_decode($response, true);

        if (!$data || !isset($data['success'])) {
            return ['success' => false, 'error' => 'Invalid API response'];
        }

        return ['success' => true, 'data' => $data];
    }

    private function normalizeAPIResponse($apiResult)
    {
        $data = $apiResult['data'];
        $moderationResult = $data['data']['items'][0] ?? null;

        if (!$moderationResult) {
            return ['success' => false, 'error' => 'No moderation result'];
        }

        $violations = $moderationResult['violations'] ?? [];
        $isFlagged = !$moderationResult['allowed'];

        $riskScore = 0;
        $severityScores = [
            'toxicity' => 0.7,
            'insults_and_bullying' => 0.6,
            'hate_speech' => 0.8,
            'threats_and_violence' => 0.9,
            'self_harm' => 1.0,
            'profanity' => 0.4
        ];

        $detectedCategories = [];
        foreach ($violations as $violation) {
            $category = $violation['type'] ?? '';
            $score = $violation['confidence'] ?? 0;
            $detectedCategories[$category] = $score;
            $weight = $severityScores[$category] ?? 0.5;
            $riskScore += $score * $weight;
        }

        $riskScore = min(100, round($riskScore * 100));

        return [
            'success' => true,
            'flagged' => $isFlagged,
            'moderation_categories' => $detectedCategories,
            'violations' => $violations,
            'risk_score' => $riskScore,
            'severity' => $this->getSeverityLevel($riskScore),
            'confidence' => $violations[0]['confidence'] ?? 0.85,
            'evidence_spans' => $violations[0]['evidence_spans'] ?? [],
            'error' => null
        ];
    }

    private function localAnalysis($text)
    {
        $lowerText = strtolower($text);
        $riskScore = 0;
        $violations = [];

        $patterns = [
            'threats_and_violence' => [
                'keywords' => ['kill you', 'murder', 'beat you', 'hurt you', 'attack', 'stab', 'shoot', 'bomb', 'destroy'],
                'weight' => 0.9
            ],
            'insults_and_bullying' => [
                'keywords' => ['hate you', 'hate how you', 'you are the worst', 'worthless', 'stupid', 'idiot', 'pathetic', 'disgusting', 'loser', 'failure'],
                'weight' => 0.6
            ],
            'hate_speech' => [
                'keywords' => ['hate how you breathe', 'garbage human', 'waste of space', 'should disappear', 'nobody wants you'],
                'weight' => 0.8
            ],
            'self_harm' => [
                'keywords' => ['kill yourself', 'go die', 'kys', 'you should die', 'rot in hell'],
                'weight' => 1.0
            ]
        ];

        foreach ($patterns as $category => $pattern) {
            foreach ($pattern['keywords'] as $keyword) {
                if (strpos($lowerText, $keyword) !== false) {
                    $violations[] = [
                        'type' => $category,
                        'keyword' => $keyword,
                        'confidence' => 0.85
                    ];
                    $riskScore += $pattern['weight'];
                }
            }
        }

        $riskScore = min(100, round($riskScore * 70));

        if (strpos($lowerText, 'hate how you breathe') !== false) {
            $riskScore = min(100, $riskScore + 20);
        }
        if (strpos($lowerText, 'you are the worst') !== false) {
            $riskScore = min(100, $riskScore + 10);
        }

        return [
            'success' => true,
            'flagged' => $riskScore >= 30,
            'moderation_categories' => [],
            'violations' => $violations,
            'risk_score' => $riskScore,
            'severity' => $this->getSeverityLevel($riskScore),
            'confidence' => 0.70,
            'evidence_spans' => [],
            'error' => null,
            'source' => 'local'
        ];
    }

    private function getSeverityLevel($score)
    {
        if ($score >= 70)
            return 'high';
        if ($score >= 30)
            return 'medium';
        return 'low';
    }
}

$aiModeration = new AIModerationAPI();
?>