<?php

declare(strict_types=1);

namespace App\Domain\RichText;

/**
 * One problem the accessibility check found in a document (A11Y-09).
 */
final readonly class Issue
{
    public const string IMAGE_ALT_MISSING = 'image_alt_missing';

    public const string IMAGE_ALT_FILE_NAME = 'image_alt_file_name';

    public const string IMAGE_REFUSED = 'image_refused';

    public const string LINK_TEXT_EMPTY = 'link_text_empty';

    public const string LINK_TEXT_ADDRESS = 'link_text_address';

    public const string LINK_TEXT_GENERIC = 'link_text_generic';

    public const string HEADING_EMPTY = 'heading_empty';

    public const string HEADING_SKIPPED = 'heading_skipped';

    public const string TABLE_HEADERS_MISSING = 'table_headers_missing';

    public const string FORMULA_UNREADABLE = 'formula_unreadable';

    /** What the author is told, as English translation keys. */
    public const array MESSAGES = [
        self::IMAGE_ALT_MISSING => 'This image has no alternative text. Describe it, or mark it as decorative.',
        self::IMAGE_ALT_FILE_NAME => 'The alternative text looks like a file name. Describe what the image shows.',
        self::IMAGE_REFUSED => 'This image failed the safety check and was removed. Take it out or upload another.',
        self::LINK_TEXT_EMPTY => 'This link has no text.',
        self::LINK_TEXT_ADDRESS => 'This link shows its address as text. Use words that say where it goes.',
        self::LINK_TEXT_GENERIC => 'This link text does not say where the link goes. Describe the destination.',
        self::HEADING_EMPTY => 'This heading has no text.',
        self::HEADING_SKIPPED => 'This heading skips a level. Use the next level down from the heading before it.',
        self::TABLE_HEADERS_MISSING => 'This table has no header cells. Add a header row or column.',
        self::FORMULA_UNREADABLE => 'This formula cannot be read. Check its LaTeX.',
    ];

    /**
     * @param  list<int>  $path  the index to follow at every level, from the document down
     * @param  string  $excerpt  a few words of the part, to recognise it by
     */
    public function __construct(
        public string $code,
        public array $path,
        public string $excerpt = '',
    ) {}

    public function message(): string
    {
        return self::MESSAGES[$this->code];
    }
}
