<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Whether a library resource can be used now (RES-04). Not stored: it
 * follows from whether the resource is archived and from the check of its
 * current file.
 */
enum ResourceAvailability: string
{
    case Available = 'available';
    case Checking = 'checking';
    case Refused = 'refused';
    case Archived = 'archived';

    /**
     * @param  ScanState|null  $file  the state of the current version's file; null for a link, a catalog reference or a file record that is gone
     */
    public static function of(bool $archived, ?ScanState $file): self
    {
        return match (true) {
            $archived => self::Archived,
            $file === ScanState::Pending => self::Checking,
            $file === ScanState::Infected, $file === ScanState::Rejected => self::Refused,
            default => self::Available,
        };
    }

    /**
     * The English label, also the translation key.
     */
    public function label(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::Checking => 'Being checked',
            self::Refused => 'Refused',
            self::Archived => 'Archived',
        };
    }
}
