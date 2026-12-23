<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A lesson's body becomes a rich-text document (CRS-06, CRS-21): JSON in
 * place of plain text. Text written so far is kept, one paragraph per line.
 * Rolling back keeps the text and loses the formatting.
 *
 * The conversion is written out here, not taken from the application, so
 * this migration keeps meaning what it meant when it ran.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->renameColumn('body', 'body_plain');
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->json('body')->nullable()->after('body_plain');
        });

        DB::table('lessons')->whereNotNull('body_plain')->orderBy('id')->chunkById(200, function ($lessons): void {
            foreach ($lessons as $lesson) {
                $document = $this->document((string) $lesson->body_plain);

                DB::table('lessons')->where('id', $lesson->id)->update([
                    'body' => $document === null ? null : json_encode($document, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                ]);
            }
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->dropColumn('body_plain');
        });
    }

    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->text('body_plain')->nullable()->after('body');
        });

        DB::table('lessons')->whereNotNull('body')->orderBy('id')->chunkById(200, function ($lessons): void {
            foreach ($lessons as $lesson) {
                $text = $this->text(json_decode((string) $lesson->body, true));

                DB::table('lessons')->where('id', $lesson->id)->update(['body_plain' => $text === '' ? null : $text]);
            }
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->dropColumn('body');
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->renameColumn('body_plain', 'body');
        });
    }

    /**
     * Plain text as a document: one paragraph per line that holds text.
     *
     * @return array{type: string, content: list<array<string, mixed>>}|null
     */
    public function document(string $text): ?array
    {
        $paragraphs = [];

        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $line = trim($line);

            if ($line !== '') {
                $paragraphs[] = ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $line]]];
            }
        }

        return $paragraphs === [] ? null : ['type' => 'doc', 'content' => $paragraphs];
    }

    /**
     * The text of a document, one line per paragraph, heading or code block.
     */
    public function text(mixed $document): string
    {
        $lines = [];
        $this->lines($document, $lines);

        return implode("\n", array_filter($lines, fn (string $line): bool => $line !== ''));
    }

    /**
     * @param  list<string>  $lines
     */
    private function lines(mixed $part, array &$lines): void
    {
        if (! is_array($part)) {
            return;
        }

        foreach (is_array($part['content'] ?? null) ? $part['content'] : [] as $child) {
            if (! is_array($child)) {
                continue;
            }

            $type = $child['type'] ?? null;

            if (in_array($type, ['paragraph', 'heading', 'codeBlock'], true)) {
                $line = '';

                foreach (is_array($child['content'] ?? null) ? $child['content'] : [] as $piece) {
                    $line .= match ($piece['type'] ?? null) {
                        'text' => (string) ($piece['text'] ?? ''),
                        'formula' => (string) ($piece['attrs']['latex'] ?? ''),
                        'hardBreak' => "\n",
                        default => '',
                    };
                }

                $lines[] = trim($line);
            } elseif ($type === 'formulaBlock') {
                $lines[] = trim((string) ($child['attrs']['latex'] ?? ''));
            } else {
                $this->lines($child, $lines);
            }
        }
    }
};
