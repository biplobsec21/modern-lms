# file-storage Specification

## Purpose

How the platform accepts, checks, quarantines, scans, stores, serves and cleans up files, and how they stay within their organization (RES-06 to RES-09, RES-15 in part, SEC-08, TEN-08).

## Requirements

### Requirement: File records kept apart from the bytes
The system SHALL keep, for every uploaded file, a record separate from its bytes holding the storage location, the original file name, the media type detected from the content, the size, a SHA-256 checksum, the uploader, what the file is for and its scan state (RES-08). The bytes SHALL be stored privately under the organization's own storage prefix, with a generated name, and SHALL never be reachable at a public address (RES-07, TEN-08).

#### Scenario: Upload recorded
- **WHEN** a member uploads "Logo Final (2).png"
- **THEN** a record holds that original name, "image/png", the size, the checksum, the member as uploader and the state "pending", and the bytes are stored under the organization's prefix with a generated name

#### Scenario: Storage path never exposed
- **WHEN** any page or response refers to a stored file
- **THEN** it names the file by its public identifier and never by its storage path

### Requirement: Upload checks
Each kind of upload SHALL declare its allowed media types and its maximum size. The system SHALL refuse a file, with a field error and without storing it, when it is larger than allowed, when the type detected from its content is not allowed for that kind, or when the detected type does not match the file name's extension (RES-06, RES-09). SVG, HTML, executable files, macro-enabled office documents and archives SHALL be refused for every kind of upload until a stated policy allows them (SEC-08).

#### Scenario: Too large
- **WHEN** someone uploads a 3 MB image where 2 MB is the limit
- **THEN** the upload is refused with a field error stating the limit and nothing is stored

#### Scenario: Disguised file
- **WHEN** someone uploads an HTML document renamed to "logo.png"
- **THEN** the upload is refused with a field error and nothing is stored

#### Scenario: Refused type
- **WHEN** someone uploads an SVG image as a logo
- **THEN** the upload is refused with a field error and nothing is stored

### Requirement: Quarantine until clean
A newly stored file SHALL be in quarantine, with the state "pending", and SHALL NOT be downloadable by anyone, its uploader included, until its state is "clean" (RES-09, SEC-08). An infected or rejected file SHALL never become downloadable.

#### Scenario: Pending file withheld
- **WHEN** the uploader requests a download of their own pending file
- **THEN** the request is refused and nothing is served

### Requirement: Background file check
A background check, run with the file's organization selected, SHALL verify the size, detected type and checksum again, re-encode images without metadata, and scan for malware (SEC-08). The file SHALL become "clean" when all checks pass, "infected" when malware is found, with the detection name, or "rejected" when another check fails; either of the last two SHALL lose its bytes but keep its record. If the scanner is unreachable, the file SHALL stay pending and be checked again later.

#### Scenario: Clean file released
- **WHEN** the check of a pending image passes
- **THEN** its state becomes "clean", the stored image no longer carries its original metadata, and permitted members can download it

#### Scenario: Infected file
- **WHEN** the scanner reports a file as infected
- **THEN** its state becomes "infected" with the detection name, its bytes are deleted, and it can never be downloaded

#### Scenario: Scanner unavailable
- **WHEN** the scanner cannot be reached during a check
- **THEN** the file stays pending and not downloadable, and the check runs again later

### Requirement: Authorized, expiring downloads
The system SHALL serve a clean file only through an address inside its organization that requires a signed-in active member who is allowed to see what the file belongs to (RES-07). Download links SHALL be signed and SHALL expire 5 minutes after they are issued (SEC-08). Responses SHALL forbid content-type sniffing and SHALL be delivered as attachments, except types on an inline allow-list, which may be displayed in the page (RES-15).

#### Scenario: Member downloads a clean file
- **WHEN** an active member who may see a clean file follows its download link within 5 minutes
- **THEN** the file is served with its original name, `X-Content-Type-Options: nosniff`, and either attachment disposition or, for an allow-listed type, inline display

#### Scenario: Expired or altered link
- **WHEN** someone follows a download link more than 5 minutes after it was issued, or a link whose signature was altered
- **THEN** the request is refused and nothing is served

#### Scenario: Link used by someone else
- **WHEN** a signed-in person who is not an active member of the file's organization follows a valid download link
- **THEN** the request is answered "not found"

### Requirement: Files stay within their organization
The system SHALL address a file by its public identifier inside its organization's address, and SHALL answer "not found" for a file of another organization, whatever permissions the person holds elsewhere. Background checks and cleanup SHALL act on each file with its own organization selected.

#### Scenario: Another organization's file
- **WHEN** a member of organization A requests a file of organization B through organization A's address, with or without a valid signature
- **THEN** the request is answered "not found" and nothing is served

### Requirement: Unused and failed files are cleaned up
The system SHALL, at least daily:

- delete clean files that were never put to use, with their records, 24 hours after upload;
- delete the bytes of files still pending after 7 days and mark them "rejected";
- delete the records of infected and rejected files 30 days after the outcome.

A file in use SHALL never be deleted by the cleanup.

#### Scenario: Abandoned upload
- **WHEN** a clean logo was uploaded 25 hours ago and never applied
- **THEN** the next cleanup deletes its bytes and its record

#### Scenario: Attached file kept
- **WHEN** the cleanup runs
- **THEN** a clean file in use as an organization's logo is kept, however old it is

#### Scenario: Stuck in the check
- **WHEN** a file has been pending for more than 7 days
- **THEN** the next cleanup deletes its bytes and marks it "rejected", and it can never be downloaded

### Requirement: File outcomes are audited
The system SHALL record an organization audit entry when a file is found infected or is rejected by the background check, naming the file by its public identifier and original name and stating the reason, without the file's content (AUD-01). An infected file SHALL also be written to the security log (SEC-12).

#### Scenario: Infected upload audited
- **WHEN** an uploaded file is found infected
- **THEN** one organization audit entry and one security log line record the file, its uploader and the detection name
