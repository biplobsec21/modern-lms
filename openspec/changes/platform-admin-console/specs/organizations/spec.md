# Spec Delta

## MODIFIED Requirements

### Requirement: Organizations are created only by operators
The system SHALL let only an operator, through the create-administrator command, or a platform administrator, through the platform console, create an organization together with its first owner. Organization members SHALL NOT be able to create or delete organizations, and no organization is personal to one user (ORG-01).

#### Scenario: Operator creates an organization
- **WHEN** an operator runs the create-administrator command with an organization name and an owner's details
- **THEN** the organization exists with that person as its owner

#### Scenario: Platform administrator creates an organization
- **WHEN** a platform administrator creates an organization from the console with an owner's details
- **THEN** the organization exists with that person as its owner

#### Scenario: User cannot create one
- **WHEN** a signed-in user without a platform administrator role sends a request to create an organization
- **THEN** no organization is created

#### Scenario: User cannot delete one
- **WHEN** an organization owner sends a request to delete their organization
- **THEN** the organization still exists

### Requirement: Organization lifecycle status limits access
The system SHALL let members use an organization's pages only while the organization is active. A suspended or archived organization SHALL become usable again as soon as a platform administrator reactivates it, with all its records as they were (ORG-01, ORG-08).

#### Scenario: Suspended organization
- **WHEN** a member opens a page of a suspended organization
- **THEN** they see a message that the organization is not available and no organization data

#### Scenario: Archived organization
- **WHEN** a member opens a page of an archived organization
- **THEN** they see a message that the organization is not available and no organization data

#### Scenario: Reactivated organization
- **WHEN** a member opens a page of an organization that was suspended and has been reactivated
- **THEN** the page is shown with the same data as before the suspension

### Requirement: Landing after sign-in
The system SHALL send a person who signs in to the organization they used last when that membership is still active, otherwise to their first active organization by name. A person with no active membership SHALL land on the platform console if they hold a platform role, otherwise on a page explaining they have no organization yet.

#### Scenario: Last organization
- **WHEN** a person who last used organization B signs in again
- **THEN** they land on organization B's dashboard

#### Scenario: Last organization no longer available
- **WHEN** a person whose membership of their last organization was suspended signs in
- **THEN** they land on another organization where they are active

#### Scenario: No organization
- **WHEN** a person with no active membership and no platform role signs in
- **THEN** they see a page saying they need an invitation from an organization, with a sign-out option, and no organization data

#### Scenario: Platform staff without an organization
- **WHEN** a platform support person with no active membership signs in
- **THEN** they land on the platform console

#### Scenario: Support view is not remembered
- **WHEN** a platform support person who last opened organization A through a support grant signs in again
- **THEN** they do not land on organization A
