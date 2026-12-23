# Spec Delta

## MODIFIED Requirements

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
