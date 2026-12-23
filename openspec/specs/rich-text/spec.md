# rich-text Specification

## Purpose

Defines the structured document used for formatted text: what it may contain, how it is cleaned when saved and when shown, how it is edited, and the accessibility check run on it.

## Requirements

### Requirement: Rich text is a structured document
Rich text SHALL be stored as a structured document, never as markup. A document SHALL hold only these parts: paragraphs, headings, bulleted and numbered lists, quotations, code blocks, horizontal rules, line breaks, tables, images, formulas and text. Text SHALL carry only these marks: bold, italic, code, subscript, superscript, link and language (CRS-21).

#### Scenario: Saved and read back
- **WHEN** an author saves a document with a heading, a numbered list and a table
- **THEN** reading it back gives the same parts in the same order

#### Scenario: Empty document
- **WHEN** an author saves a document that holds no text, image or formula
- **THEN** it is stored as "no content"

### Requirement: Documents are cleaned when saved
When a document is saved, every part, mark and attribute that is not allowed SHALL be removed before it is stored. A part that is not allowed SHALL be removed with what it contains; a mark that is not allowed SHALL be removed and its text kept. Input that is not a document SHALL be refused (CRS-21).

#### Scenario: Unknown part
- **WHEN** a request saves a document holding a paragraph and a part of type "script"
- **THEN** the paragraph is stored and the unknown part is not

#### Scenario: Unknown attribute
- **WHEN** a request saves a paragraph that carries a style or an event attribute
- **THEN** the paragraph is stored without that attribute

#### Scenario: Unknown mark
- **WHEN** a request saves text carrying a colour mark
- **THEN** the text is stored without the mark

#### Scenario: Not a document
- **WHEN** a request sends plain markup or a list where a document is expected
- **THEN** it is refused with a field error and nothing is saved

### Requirement: Documents are cleaned again when shown
Every time a document is shown, it SHALL be cleaned by the same rules as on saving, and the page SHALL build its elements from the allowed parts only. Text inside a document SHALL always be displayed as text and SHALL never be interpreted as markup (CRS-21).

#### Scenario: Markup typed as text
- **WHEN** a document's paragraph contains the text `<script>alert(1)</script>`
- **THEN** the page shows those characters and runs nothing

#### Scenario: Stored content that is no longer allowed
- **WHEN** a stored document holds a part that the rules do not allow
- **THEN** that part is not sent to the page and the other parts are shown

### Requirement: Document limits
A document SHALL hold at most 100,000 characters of text, 3,000 parts and 20 levels of nesting. A document beyond a limit SHALL be refused, never shortened.

#### Scenario: Too long
- **WHEN** an author saves a document with 100,001 characters of text
- **THEN** it is refused with a field error that states the limit, and nothing is saved

#### Scenario: Nested too deeply
- **WHEN** a request saves lists nested beyond 20 levels
- **THEN** it is refused with a field error and nothing is saved

### Requirement: Headings
A document SHALL offer heading levels 2, 3 and 4, because level 1 is the title of the page that shows the document. A heading of another level SHALL be stored as the nearest allowed level (A11Y-09).

#### Scenario: Pasted top-level heading
- **WHEN** an author pastes content whose heading is level 1
- **THEN** it is stored and shown as a level 2 heading

#### Scenario: Deep heading
- **WHEN** a request saves a heading of level 6
- **THEN** it is stored as a level 4 heading

### Requirement: Links
A link SHALL have a web address starting with `http://` or `https://`, or an email address link. A link with any other address SHALL be removed and its text kept. A web link SHALL open in a new tab without giving the opened page access to this one, and SHALL tell the reader that it opens in a new tab.

#### Scenario: Web link
- **WHEN** a reader follows the link "Safety guide" in a document
- **THEN** the address opens in a new tab, and the link's name includes "opens in a new tab"

#### Scenario: Script address
- **WHEN** a request saves the text "Guide" linked to a `javascript:` or `data:` address
- **THEN** "Guide" is stored as text without a link

### Requirement: Tables
A table SHALL be made of rows of cells, where a cell is a header cell or a data cell. A table SHALL have at most 20 columns and 100 rows, and cells SHALL NOT span rows or columns. A table inserted in the editor SHALL start with a row of header cells (A11Y-09).

#### Scenario: New table
- **WHEN** an author inserts a table of 3 columns and 3 rows
- **THEN** its first row is three header cells and the page shows them as column headers

#### Scenario: Spanning cell
- **WHEN** a request saves a cell that spans two columns
- **THEN** the cell is stored as a single cell

#### Scenario: Too many columns
- **WHEN** a request saves a table with 21 columns
- **THEN** it is refused with a field error and nothing is saved

### Requirement: Formulas
A formula SHALL be stored as LaTeX source of at most 1,000 characters, either inline with text or as a block of its own, and SHALL be shown as MathML. A formula SHALL never be stored or shown as an image of an equation. LaTeX commands that load content, link to an address or add markup SHALL NOT take effect (CRS-21).

#### Scenario: Fraction
- **WHEN** an author inserts the formula `\frac{a}{b}`
- **THEN** the page shows it as MathML that a screen reader can read as a fraction

#### Scenario: Source that cannot be read
- **WHEN** a document holds a formula whose LaTeX cannot be parsed
- **THEN** the page shows the source text marked as a formula that could not be displayed

#### Scenario: Command that links out
- **WHEN** a formula uses a command that links to an address or loads an image
- **THEN** no link or image is produced

### Requirement: Language of parts
An author SHALL be able to mark a run of text as being in another language, chosen from the platform's content languages. The marked text SHALL be shown with that language declared, and with right-to-left direction for a right-to-left language. A language outside the list SHALL be removed and its text kept (A11Y-09).

#### Scenario: Bangla phrase in an English lesson
- **WHEN** an author marks a phrase as Bangla
- **THEN** the page declares Bangla for that phrase, so a screen reader pronounces it in Bangla

#### Scenario: Unknown language
- **WHEN** a request marks text with a language code that is not on the list
- **THEN** the text is stored without the mark

### Requirement: Images in a document
An image in a document SHALL refer to a stored file by its identifier and SHALL never hold a web address. It SHALL carry alternative text of at most 300 characters, or be marked decorative. A decorative image SHALL be hidden from assistive technology (A11Y-09).

#### Scenario: Image by web address
- **WHEN** a request saves an image part that holds a web address instead of a file identifier
- **THEN** the image part is removed and the other parts are stored

#### Scenario: Decorative image
- **WHEN** a document shows an image marked decorative
- **THEN** it has empty alternative text and assistive technology skips it

### Requirement: Editing by keyboard
The editor SHALL offer a control for every allowed part and mark, and SHALL be fully operable by keyboard. The toolbar SHALL be one stop in the tab order, moved through with the arrow keys, and each control SHALL expose its name and whether it is on. Dialogs for links, tables, images and formulas SHALL return focus to the text when they close (A11Y-05, A11Y-13).

#### Scenario: Bold by keyboard
- **WHEN** an author selects a word with the keyboard, moves to the toolbar and activates "Bold"
- **THEN** the word is bold, "Bold" reports that it is on, and focus returns to the text

#### Scenario: Link dialog closed
- **WHEN** an author closes the link dialog with Escape
- **THEN** nothing changes and focus is back in the text at the same place

### Requirement: Pasted content keeps only what is allowed
When content is pasted into the editor, the editor SHALL keep the allowed structure and SHALL drop fonts, colours, sizes, scripts, embedded frames and any other part that is not allowed.

#### Scenario: Pasted from a word processor
- **WHEN** an author pastes a heading, a coloured paragraph and a list copied from a word processor
- **THEN** the editor holds a heading, a paragraph without colour and a list

### Requirement: Alternative text is asked for
Inserting an image SHALL ask the author for alternative text or a "decorative" mark, and SHALL NOT complete without one of the two (A11Y-09).

#### Scenario: Neither given
- **WHEN** an author confirms the image dialog with no alternative text and "decorative" not ticked
- **THEN** the dialog stays open with an error on the alternative text field

#### Scenario: Marked decorative
- **WHEN** an author ticks "decorative" and confirms
- **THEN** the image is inserted without alternative text

### Requirement: Accessibility check
The system SHALL check a document and report each of these: an image with neither alternative text nor a decorative mark; alternative text that is a file name; a link whose text is empty, is its own address or is a generic phrase such as "click here"; a heading with no text; a heading that skips a level; a table with no header cell; a formula that cannot be read. The check SHALL never prevent saving (A11Y-09).

#### Scenario: Generic link text
- **WHEN** a document holds a link whose text is "click here"
- **THEN** the report names that link and asks for text that says where the link goes

#### Scenario: Skipped heading level
- **WHEN** a level 4 heading follows a level 2 heading with no level 3 between them
- **THEN** the report names the level 4 heading

#### Scenario: Table without headers
- **WHEN** a document holds a table whose cells are all data cells
- **THEN** the report names the table and asks for a header row or column

#### Scenario: Nothing to report
- **WHEN** a document has none of these problems
- **THEN** the report says that no problems were found

#### Scenario: Saving with problems
- **WHEN** an author saves a document that has open problems
- **THEN** the document is saved

### Requirement: The check runs while authoring
While an author edits, the editor SHALL show the number of problems and the list, updated within a few seconds after the author stops typing. Choosing a problem SHALL move to the part it is about. A change in the number of problems SHALL be announced to screen readers without moving focus (A11Y-09).

#### Scenario: Problem appears
- **WHEN** an author types a link whose text is "here" and pauses
- **THEN** the panel shows one problem, and a screen reader announces "1 accessibility problem"

#### Scenario: Problem fixed
- **WHEN** the author changes that link's text to "Workshop safety guide" and pauses
- **THEN** the panel says that no problems were found

#### Scenario: Go to the problem
- **WHEN** the author chooses a problem about a table
- **THEN** the cursor moves into that table
