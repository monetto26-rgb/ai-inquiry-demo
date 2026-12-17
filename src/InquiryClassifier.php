<?php

declare(strict_types=1);

namespace Demo;

use Anthropic\Client;

/**
 * 問い合わせ本文をAIで分類し、返信の下書きを作るクラス。
 * 返り値は必ず決まった形の配列になるよう、構造化出力（JSONスキーマ）を使う。
 */
final class InquiryClassifier
{
    /** 分類カテゴリ。案件ごとにここを差し替える想定。 */
    public const CATEGORIES = ['見積もり依頼', '不具合・クレーム', '使い方の質問', '採用・営業', 'その他'];

    private const SYSTEM_PROMPT = <<<'TXT'
あなたは中小企業の問い合わせ窓口の担当者です。
届いた問い合わせを読み、カテゴリ・緊急度・要約・返信の下書きを作ってください。
- 緊急度は、業務が止まっている、怒っている、期限が迫っている場合に high にします。
- 返信の下書きは丁寧な日本語で、事実が分からない点は「確認のうえご連絡します」とし、約束や金額を作らないでください。
TXT;

    public function __construct(
        private readonly Client $client,
        private readonly string $model = 'claude-opus-5-5',
    ) {
    }

    /**
     * @return array{category: string, urgency: string, summary: string, reply_draft: string}
     */
    public function classify(string $inquiry): array
    {
        $message = $this->client->messages->create(
            model: $this->model,
            maxTokens: 4000,
            system: self::SYSTEM_PROMPT,
            messages: [
                ['role' => 'user', 'content' => "次の問い合わせを処理してください。\n\n<inquiry>\n{$inquiry}\n</inquiry>"],
            ],
            outputConfig: [
                'effort' => 'low',
                'format' => [
                    'type' => 'json_schema',
                    'schema' => [
                        'type' => 'object',
                        'properties' => [
                            'category' => ['type' => 'string', 'enum' => self::CATEGORIES],
                            'urgency' => ['type' => 'string', 'enum' => ['high', 'normal', 'low']],
                            'summary' => ['type' => 'string', 'description' => '1〜2文の要約'],
                            'reply_draft' => ['type' => 'string', 'description' => '返信メールの下書き'],
                        ],
                        'required' => ['category', 'urgency', 'summary', 'reply_draft'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
        );

        if ($message->stopReason === 'refusal') {
            throw new \RuntimeException('AIがこの問い合わせの処理を断りました。');
        }

        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $data = json_decode($block->text, true, flags: JSON_THROW_ON_ERROR);
                return $data;
            }
        }

        throw new \RuntimeException('AIの応答に結果が含まれていませんでした。');
    }
}
