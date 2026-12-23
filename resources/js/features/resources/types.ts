/*
 * The resource library as the server sends it (openspec: resource-library,
 * RES-01 to RES-06, RES-10). Every `id` is a public id. Titles, authors,
 * notes, tags and labels are organization content and shown as entered;
 * type, kind, availability and language labels arrive already translated.
 */

import type { PaginationMeta } from '@/types/pagination';

/** What a resource is. Chosen when it is added and never changed. */
export type ResourceKind = 'file' | 'link' | 'reference';

/** What the library lists and filters a resource by. */
export type ResourceType =
    | 'pdf'
    | 'document'
    | 'spreadsheet'
    | 'presentation'
    | 'image'
    | 'link'
    | 'reference';

/** Whether a resource can be used now. */
export type ResourceAvailability =
    | 'available'
    | 'checking'
    | 'refused'
    | 'archived';

/** Where the check of an uploaded file stands. */
export type ResourceFileState = 'clean' | 'checking' | 'infected' | 'rejected';

export type ResourceOption = { value: string; label: string };

/** A row of the library (`App\Data\ResourceList`). */
export type ResourceRow = {
    id: string;
    title: string;
    type: ResourceType;
    typeLabel: string;
    author: string | null;
    /** The language's label. */
    language: string | null;
    /** The current version's number. */
    version: number | null;
    versionLabel: string | null;
    /** The current version's ISBN or catalog number. */
    identifier: string | null;
    availability: ResourceAvailability;
    availabilityLabel: string;
};

export type PaginatedResources = {
    data: ResourceRow[];
    meta: PaginationMeta;
};

/**
 * The filters the server applied to the library. An empty string means
 * "any"; without an availability the server leaves archived resources out.
 */
export type ResourceFilters = {
    search: string;
    type: string;
    language: string;
    tag: string;
    availability: string;
    mine: boolean;
};

/** What the library's filters offer. */
export type ResourceFilterOptions = {
    types: ResourceOption[];
    languages: ResourceOption[];
    tags: string[];
    availabilities: ResourceOption[];
};

/** The file of one version of a file resource. */
export type ResourceFile = {
    /** The file name as it was uploaded. */
    name: string;
    /** In bytes. */
    size: number;
    extension: string;
    state: ResourceFileState;
    /** A signed link that sends the file; only while the file is clean. */
    downloadUrl: string | null;
};

/** One version of a resource: a file, an address or an edition. */
export type ResourceVersion = {
    number: number;
    current: boolean;
    label: string | null;
    /** `YYYY-MM-DD`. */
    publishedOn: string | null;
    /** ISBN or catalog number. */
    identifier: string | null;
    /** What changed; the first version has none. */
    note: string | null;
    addedBy: string | null;
    /** ISO 8601. */
    addedAt: string | null;
    /** Links only. */
    url: string | null;
    /** Files only. */
    file: ResourceFile | null;
};

/** One resource with its versions (`App\Data\ResourceDetails`). */
export type ResourceDetails = {
    id: string;
    kind: ResourceKind;
    kindLabel: string;
    type: ResourceType;
    typeLabel: string;
    title: string;
    author: string | null;
    description: string | null;
    language: { code: string; label: string } | null;
    audience: string | null;
    /** What a person wrote about the rights. Nothing else is ever shown. */
    rightsNote: string | null;
    tags: string[];
    availability: ResourceAvailability;
    availabilityLabel: string;
    archived: boolean;
    addedBy: string | null;
    /** ISO 8601. */
    addedAt: string | null;
    /** Newest first; exactly one is the current version. */
    versions: ResourceVersion[];
    /** The change counter the forms send back (openspec: edit-conflicts). */
    lockVersion: number;
    /** When the resource last changed (ISO 8601). */
    changedAt: string | null;
};

/** What the signed-in user may do with one resource. */
export type ResourceAbilities = {
    /** One of the people who may change it: told why a file was refused. */
    change: boolean;
    update: boolean;
    supersede: boolean;
    archive: boolean;
    restore: boolean;
    delete: boolean;
};

/** The longest each field may be, as the server enforces it. */
export type ResourceLimits = {
    title: number;
    author: number;
    description: number;
    audience: number;
    rightsNote: number;
    label: number;
    identifier: number;
    url: number;
    note: number;
    /** Most tags on one resource. */
    tags: number;
    tagLength: number;
};

/** What the resource forms offer and allow (`App\Data\ResourceFormOptions`). */
export type ResourceFormOptions = {
    languages: ResourceOption[];
    file: {
        maxBytes: number;
        /** The accepted file types as a sentence part, e.g. "PDF, Word". */
        typesLabel: string;
        /** Without dots. */
        extensions: string[];
    };
    limits: ResourceLimits;
};
