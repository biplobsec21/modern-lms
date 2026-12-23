# lesson-content Specification

## Purpose

Covers what a lesson's body holds and who may put it there and see it: the rich-text body, the images inside it from upload to cleanup, and the accessibility report shown to the lesson's editors.

## Requirements

### Requirement: Lesson body is rich text
A lesson's body SHALL be a rich-text document. People who may edit the course's outline SHALL write it in the rich-text editor, and people who may view courses SHALL read it on the lesson page. The body SHALL be cleaned on saving and again on showing, as rich text requires (CRS-06, CRS-21).

#### Scenario: Teacher formats a lesson
- **WHEN** a teacher who instructs a course saves a lesson body with a heading, a list and a formula
- **THEN** the lesson page shows the heading, the list and the formula to the teacher and to an assessor

#### Scenario: Crafted request
- **WHEN** a request saves a lesson body that holds a part or an attribute that is not allowed
- **THEN** the lesson is saved without it

#### Scenario: Body too long
- **WHEN** an editor saves a lesson whose body is beyond the rich-text limits
- **THEN** the lesson is refused with a field error on the body and nothing is saved

### Requirement: Existing lesson text is kept
A lesson body written as plain text before this capability SHALL keep all of its text, with each line as a paragraph. A lesson that had no body SHALL still have none.

#### Scenario: Two lines
- **WHEN** a lesson's body was "Wear goggles." on one line and "Tie back long hair." on the next
- **THEN** its body is two paragraphs with those sentences, in that order

#### Scenario: No body
- **WHEN** a lesson had no body
- **THEN** it has no body afterwards

### Requirement: Uploading lesson images
A person who may edit a course's outline SHALL be able to upload PNG, JPEG and WebP images of at most 5 MB and 4,096 pixels on each side for its lessons. An upload SHALL pass the upload checks, SHALL stay in quarantine until it is clean, and SHALL be saved again without its metadata. A refused upload SHALL be answered with the reason. Anyone else SHALL be refused (CRS-06, RES-09, SEC-08).

#### Scenario: Image uploaded
- **WHEN** a teacher who instructs a course uploads a 1 MB PNG in the lesson editor and gives it alternative text
- **THEN** the editor shows that the image is being checked and, once it is clean, shows the image without the page being reloaded

#### Scenario: Type not allowed
- **WHEN** an editor uploads an SVG image or an HTML file renamed to ".png"
- **THEN** the upload is refused, nothing is stored, and the editor shows the reason

#### Scenario: Too large
- **WHEN** an editor uploads a 6 MB image
- **THEN** the upload is refused with a message that states the 5 MB limit

#### Scenario: Not an editor
- **WHEN** an assessor or a learner sends an image upload for a course
- **THEN** the request is refused and nothing is stored

### Requirement: Images a lesson may use
A lesson body SHALL hold at most 30 images. Each image SHALL be a lesson image of the same organization that has not failed its check, and that the person saving either uploaded or can already see in a lesson of a course they may view. A body that refers to any other image SHALL be refused with a field error, and nothing SHALL be saved (TEN-02).

#### Scenario: Own upload
- **WHEN** an editor saves a lesson whose body refers to an image they uploaded a moment ago
- **THEN** the lesson is saved and uses that image

#### Scenario: Copied from another lesson
- **WHEN** an editor copies an image from one lesson of a course into another lesson of the same course and saves
- **THEN** both lessons use the image

#### Scenario: Another organization's image
- **WHEN** a request saves a lesson body that refers to an image of another organization
- **THEN** the lesson is refused with a field error on the body and nothing is saved

#### Scenario: Unknown image
- **WHEN** a request saves a lesson body that refers to an image that does not exist
- **THEN** the lesson is refused with a field error on the body and nothing is saved

### Requirement: Who sees lesson images
A clean image used by a lesson SHALL be shown, through expiring links, to people who may view that lesson's course and to nobody else. An image that no saved lesson uses yet SHALL be shown only to the person who uploaded it (RES-07, TEN-02).

#### Scenario: Assessor reads the lesson
- **WHEN** an assessor opens a lesson whose body holds a clean image
- **THEN** the image is shown with its alternative text

#### Scenario: Member who may not view courses
- **WHEN** an active member who may not view courses follows a valid link to a lesson image
- **THEN** the request is refused and nothing is served

#### Scenario: Another organization
- **WHEN** a member of another organization follows a link to a lesson image
- **THEN** the request is answered "not found"

#### Scenario: Unsaved image
- **WHEN** an editor uploads an image and has not saved the lesson
- **THEN** the uploader can see it once it is clean, and another editor of the same course cannot

### Requirement: Images that are not clean
An image that is still being checked, or that failed its check, SHALL never be shown. In its place the lesson page SHALL say that the image is being checked, or that the image was removed because it failed the safety check. The lesson's editors SHALL see a failed image listed among the lesson's problems.

#### Scenario: Still being checked
- **WHEN** a reader opens a lesson whose image is still pending
- **THEN** the page shows a notice in place of the image and no image bytes are served

#### Scenario: Failed the check
- **WHEN** a lesson's image is found infected after the lesson was saved
- **THEN** the lesson page shows the removal notice in its place, and the editor sees the image listed as a problem to fix

### Requirement: Images no longer used
When no lesson, no kept revision of a lesson and no version of a course uses an image any longer, because it was taken out of the body or because its lesson, module or course was deleted, the image SHALL be treated as unused and SHALL be removed by the file cleanup. An image that another lesson, a kept revision or any version still uses SHALL be kept.

#### Scenario: Image removed from the body
- **WHEN** an editor removes the only use of an image from a lesson and saves, no kept revision uses it any longer, and the image is more than 24 hours old
- **THEN** the next file cleanup deletes the image's bytes and its record

#### Scenario: Still used elsewhere
- **WHEN** an image used by two lessons is removed from one of them
- **THEN** the image is kept and the other lesson still shows it

#### Scenario: Course deleted
- **WHEN** a course is deleted
- **THEN** the images that only its lessons used become unused

#### Scenario: Still used by a version
- **WHEN** an image that a published version uses is removed from the lesson and saved
- **THEN** the image is kept

#### Scenario: Still used by a revision
- **WHEN** an image is removed from a lesson's body and an earlier revision of the lesson used it
- **THEN** the image is kept for as long as that revision is kept

### Requirement: Accessibility report for a lesson
The lesson page and the lesson's edit page SHALL show the accessibility check's report for the stored body to people who may edit the lesson. People who may only view the lesson SHALL NOT see the report (A11Y-09).

#### Scenario: Editor sees the report
- **WHEN** a teacher opens a lesson they may edit whose body has a table without header cells
- **THEN** the page shows one accessibility problem that names the table

#### Scenario: Viewer sees no report
- **WHEN** an assessor opens the same lesson
- **THEN** the page shows the body and no report
