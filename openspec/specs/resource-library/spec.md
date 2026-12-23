# resource-library Specification

## Purpose

Covers an organization's library of teaching resources (uploaded files, web links and catalog references): who may see and change it, what a resource holds, which files are accepted, how resources are found, superseded, archived and deleted, and what the library says about rights.

## Requirements

### Requirement: Library permissions
The system SHALL have three permissions for the library: "View the resource library", "Add resources" and "Manage resources". By default owners, administrators, training managers, teachers and assessors SHALL hold the first; owners, administrators, training managers and teachers the second; owners, administrators and training managers the third. The navigation SHALL show "Resources" only to people who may view the library.

#### Scenario: Assessor reads only
- **WHEN** an assessor opens the library
- **THEN** they see the resources and can download their files, and are refused when they try to add one

#### Scenario: Learner
- **WHEN** a learner requests the library or a resource
- **THEN** the request is refused and the navigation shows no "Resources" entry

### Requirement: What each library permission allows
"View the resource library" SHALL allow opening the library and a resource and downloading its files. "Add resources" SHALL allow adding a resource, and changing, superseding, archiving, restoring and deleting a resource the person added. "Manage resources" SHALL allow those changes on any resource of the organization. A person without the permission an action needs SHALL be refused.

#### Scenario: Teacher adds a resource
- **WHEN** a teacher adds a resource
- **THEN** the resource is in the library and the teacher is shown as the person who added it

#### Scenario: Teacher and someone else's resource
- **WHEN** a teacher tries to change, supersede, archive or delete a resource that a colleague added
- **THEN** the request is refused

#### Scenario: Manager and someone else's resource
- **WHEN** a training manager changes a resource that a teacher added
- **THEN** the change is saved

### Requirement: Kinds of resource
A resource SHALL be one of three kinds, chosen when it is added and never changed afterwards (RES-01):

- a file, which is uploaded;
- a link, which is a web address;
- a catalog reference, which names an item by its ISBN or catalog number and has no file and no address.

#### Scenario: File
- **WHEN** a teacher adds a resource with an uploaded PDF
- **THEN** the library lists it as a file with its name and size

#### Scenario: Link
- **WHEN** a teacher adds a resource with the address "https://example.org/safety-guide"
- **THEN** the library lists it as a link, and its page offers the address as a link that opens in a new tab

#### Scenario: Catalog reference
- **WHEN** a teacher adds a catalog reference with the ISBN "978-0-13-468599-1"
- **THEN** the library lists it as a catalog reference with that ISBN, and its page offers nothing to download or open

### Requirement: Resource details
A resource SHALL hold a title, which is required and at most 200 characters, and MAY hold an author or source (at most 200 characters), a description (at most 2,000), a language from the languages the platform lists, tags with the same limits as a course's tags, who it is for (at most 120), and a rights note (at most 1,000) (RES-02).

#### Scenario: Title missing
- **WHEN** someone saves a resource without a title
- **THEN** the save is refused with a field error on the title

#### Scenario: Details shown
- **WHEN** a teacher adds a resource with every detail filled in
- **THEN** the resource's page shows each of them

#### Scenario: Tags shared with courses
- **WHEN** a teacher gives a resource the tag "Welding", which a course already uses
- **THEN** the resource uses the same tag, and the tag is not created a second time

### Requirement: Version details
Each version of a resource MAY hold a version label of at most 40 characters, a publication date, and an ISBN or catalog number of at most 60 characters (RES-02). A catalog reference SHALL require the ISBN or catalog number.

#### Scenario: Catalog reference without a number
- **WHEN** someone adds a catalog reference without an ISBN or catalog number
- **THEN** the save is refused with a field error on that field

#### Scenario: Edition details shown
- **WHEN** a teacher adds a resource with the version label "3rd edition" and a publication date
- **THEN** the resource's page shows both with its current version

### Requirement: Accepted files
The library SHALL accept these files and no others (RES-06): PDF, Word documents (.docx), Excel workbooks (.xlsx), PowerPoint presentations (.pptx), plain text (.txt), CSV, and PNG, JPEG and WebP images. A file SHALL be at most 25 MB. A refused file SHALL give a field error that names the accepted formats or the limit, and nothing SHALL be stored.

#### Scenario: Accepted document
- **WHEN** a teacher uploads a 3 MB .docx file without macros
- **THEN** the resource is added

#### Scenario: Format not accepted
- **WHEN** a teacher uploads a .doc, .zip or .mp4 file
- **THEN** the upload is refused with a field error that names the accepted formats

#### Scenario: Too large
- **WHEN** a teacher uploads a 30 MB PDF
- **THEN** the upload is refused with a field error stating the 25 MB limit

#### Scenario: Wrong name for its content
- **WHEN** a teacher uploads a PDF renamed to end in ".docx"
- **THEN** the upload is refused with a field error and nothing is stored

### Requirement: Office documents are inspected
A Word, Excel or PowerPoint file SHALL be refused when it contains macros or ActiveX controls, when it is not a well-formed document of the format its name states, or when its contents expand to more than a stated size or number of parts (SEC-08).

#### Scenario: Macros inside
- **WHEN** a teacher uploads a macro-enabled Word document renamed to end in ".docx"
- **THEN** the upload is refused with a field error and nothing is stored

#### Scenario: Expands too far
- **WHEN** a teacher uploads a small .xlsx file whose contents declare several gigabytes when expanded
- **THEN** the upload is refused with a field error and nothing is stored

### Requirement: Files are checked before anyone can download them
A resource's file SHALL go through the organization's file check and SHALL NOT be downloadable by anyone until the check finds it clean (RES-09). Until then the resource SHALL be shown as "being checked". A file the check refuses SHALL never be downloadable, and its resource SHALL be shown as "refused", with the reason shown to the people who may change it. Images SHALL be decoded and saved again by the check.

#### Scenario: Being checked
- **WHEN** a teacher opens a resource whose file has not been checked yet
- **THEN** the page says the file is being checked and offers no download

#### Scenario: Infected
- **WHEN** the check finds the file infected
- **THEN** the resource is shown as refused, no one can download the file, and the person who added it can supersede or delete the resource

### Requirement: Downloading resource files
A clean file SHALL be downloadable only by an active member who may view the library, through an expiring signed link, and SHALL always be sent as a download and never displayed in the page (RES-07).

#### Scenario: Clean
- **WHEN** the check finds the file clean
- **THEN** the resource's page offers a download, and the file arrives with its original name as an attachment

#### Scenario: Not allowed to view the library
- **WHEN** a member without "View the resource library" follows a valid download link to a resource's file
- **THEN** the request is refused

### Requirement: Link addresses
A link's address SHALL start with "http://" or "https://" and be at most 2,000 characters. The system SHALL store the address as given and SHALL NOT fetch it. The address SHALL be offered as a link that opens in a new tab and tells the destination neither where the visitor came from nor anything about the opening page.

#### Scenario: Not a web address
- **WHEN** someone adds a link with the address "javascript:alert(1)" or "ftp://example.org/file"
- **THEN** the save is refused with a field error on the address

#### Scenario: Address not fetched
- **WHEN** someone adds a link to an address inside the organization's own network
- **THEN** the address is saved and the server makes no request to it

### Requirement: Rights
The library SHALL NOT imply that a resource may be shared or redistributed (RES-10). The form for uploading a file SHALL state that uploading gives no right to share it and that only material the organization may use should be added. A file SHALL require a rights note; a link or a catalog reference MAY have one. A resource's page SHALL show the rights note beside what can be downloaded or opened.

#### Scenario: File without a rights note
- **WHEN** a teacher uploads a file and leaves the rights note empty
- **THEN** the save is refused with a field error on the rights note

#### Scenario: Rights shown at the download
- **WHEN** a teacher opens a file resource whose rights note is "Written by our staff. Internal use only."
- **THEN** that note is shown beside the download

#### Scenario: No licence implied
- **WHEN** a teacher opens a link resource that has no rights note
- **THEN** the page says that no rights note was given, and does not call the resource free, open or licensed

### Requirement: Library list
The library SHALL list the organization's resources by title, in pages, with each resource's type, author or source, language, version and availability. Availability SHALL be one of: available, being checked, refused or archived. Without an availability filter, archived resources SHALL be left out.

#### Scenario: Archived left out
- **WHEN** a teacher opens the library without a filter
- **THEN** archived resources are not listed, and choosing the availability "archived" lists them

#### Scenario: Nothing found
- **WHEN** no resource matches
- **THEN** the page says so and offers to clear the filters

### Requirement: Search and filters
The library SHALL support a search that matches the title, the author or source, and the current version's ISBN or catalog number, and filters by type (PDF, document, spreadsheet, presentation, image, link, catalog reference), language, tag, availability, and the resources the person added (RES-04). Filters SHALL combine, and the page address SHALL keep them.

#### Scenario: Search by author
- **WHEN** a teacher searches for "Hossain" and one resource has the author "R. Hossain"
- **THEN** the list shows that resource

#### Scenario: Search characters taken literally
- **WHEN** a teacher searches for "100%"
- **THEN** only resources containing "100%" are listed

#### Scenario: Filters combined
- **WHEN** a teacher filters by the type "PDF" and the tag "Welding"
- **THEN** the list shows only PDF resources that have that tag

### Requirement: Changing details
Someone who may change a resource SHALL be able to change its details, and the version label, publication date and ISBN or catalog number of its current version. The kind, the file and the address SHALL NOT change this way. A save based on an out-of-date copy SHALL be refused as the edit-conflicts specification describes, with nothing overwritten.

#### Scenario: Details changed
- **WHEN** a teacher changes the title and tags of a resource they added
- **THEN** the resource's page shows the new title and tags

#### Scenario: Two people edit the same resource
- **WHEN** two managers open a resource's details, the first saves a new title, and the second then saves a new description
- **THEN** the second save is refused, the first manager's title is kept, and the second manager is told that someone else changed the resource

#### Scenario: Earlier versions untouched
- **WHEN** someone changes the version label of a resource that has three versions
- **THEN** only the current version's label changes

### Requirement: Superseding a resource
Someone who may change a resource SHALL be able to supersede it: give a file resource a new file, a link a new address, or a catalog reference a new edition, with a note of at most 500 characters saying what changed (RES-05). Superseding SHALL add a version numbered one higher, which becomes the current one. A new file SHALL pass the same checks as a first upload. Superseding from an out-of-date copy SHALL be refused.

#### Scenario: New file
- **WHEN** a teacher supersedes a resource with a corrected PDF and the note "Fixed the torque table"
- **THEN** the resource shows version 2 as current, with that note, and version 1 is still listed and downloadable

#### Scenario: Note missing
- **WHEN** someone supersedes a resource without a note
- **THEN** the request is refused with a field error on the note

#### Scenario: Refused new file
- **WHEN** someone supersedes a resource with a file that is not accepted
- **THEN** the request is refused with a field error, and the resource keeps its current version

#### Scenario: Superseded by someone else meanwhile
- **WHEN** two people open the same resource and both supersede it, one after the other, without reloading
- **THEN** the second is refused and told that someone else changed the resource

### Requirement: Version history
Earlier versions SHALL be kept and never changed (RES-05). A resource's page SHALL list its versions, newest first, each with its number, version label, publication date, who added it and when, and its note. People who may view the library SHALL be able to download the clean file of any version, with earlier versions marked as superseded.

#### Scenario: New edition of a catalog reference
- **WHEN** a teacher supersedes a catalog reference with the version label "4th edition" and a new ISBN
- **THEN** the resource shows the new ISBN, and the earlier edition is listed in its history with the earlier ISBN

#### Scenario: Earlier file still downloadable
- **WHEN** a teacher opens a resource with three file versions
- **THEN** the history lists the three, newest first, and offers the file of each, with versions 1 and 2 marked as superseded

### Requirement: Archiving and restoring
Someone who may change a resource SHALL be able to archive it and to restore it. An archived resource SHALL keep its details, versions and files, SHALL be marked as archived on its page, and SHALL NOT be changed or superseded until it is restored.

#### Scenario: Archived
- **WHEN** a manager archives a resource
- **THEN** the library no longer lists it without the "archived" filter, and its page says it is archived

#### Scenario: Change refused while archived
- **WHEN** someone tries to change or supersede an archived resource
- **THEN** the request is refused

#### Scenario: Restored
- **WHEN** a manager restores an archived resource
- **THEN** the library lists it again and it can be changed

### Requirement: Deleting a resource
Someone who may change a resource SHALL be able to delete it after confirming. Deleting SHALL remove the resource, its versions and its tag links, and SHALL leave its files to the file cleanup.

#### Scenario: Deleted
- **WHEN** a teacher deletes a resource they added and confirms
- **THEN** the resource is gone from the library, its page answers "not found", and its files can no longer be downloaded

#### Scenario: Tags kept
- **WHEN** a resource with the tag "Welding" is deleted
- **THEN** the tag still exists for the courses and resources that use it

### Requirement: Library changes are audited
Adding, changing, superseding, archiving, restoring and deleting a resource SHALL each write an audit entry with who did it, the resource, and what changed. A change of details SHALL list the changed fields with their old and new values; superseding SHALL record the new version's number and its file name or address.

#### Scenario: Superseding audited
- **WHEN** a teacher supersedes a resource
- **THEN** the audit trail has an entry naming the teacher, the resource, version 2 and the new file's name

#### Scenario: Nothing changed
- **WHEN** someone saves a resource's details without changing anything
- **THEN** no audit entry is written

### Requirement: Resources stay within their organization
A resource, its versions and its files SHALL belong to one organization. The system SHALL answer "not found" for a resource or version of another organization, whatever permissions the person holds elsewhere, and SHALL never list, search, download or change one from another organization. Addresses and page data SHALL use public identifiers, never internal numbers.

#### Scenario: Another organization's resource
- **WHEN** a manager of organization A requests a resource of organization B through organization A's address
- **THEN** the request is answered "not found"

#### Scenario: Lists show only the organization's own
- **WHEN** a teacher of organization A searches the library with a word that matches a resource of organization B
- **THEN** the list does not show that resource
