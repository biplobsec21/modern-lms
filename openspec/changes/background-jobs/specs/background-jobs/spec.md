# Spec Delta

## Purpose

Runs work that should not hold up a page, such as messages, file checks and later scoring and imports, on prioritised queues that retry safely, protect personal data and record failures, and runs scheduled maintenance once and without overlap.

## ADDED Requirements

### Requirement: Queues outside tests run on Redis
Outside automated tests, the system SHALL run background jobs on Redis or Valkey under a supervisor that restarts workers. It SHALL refuse to start with the database or synchronous queue in any environment other than local development and tests (OPS-06).

#### Scenario: Production configuration
- **WHEN** the application starts in production or staging with the database queue configured
- **THEN** it refuses to start and names the setting to change

#### Scenario: Local development
- **WHEN** a developer runs the documented development command with the local Valkey container running
- **THEN** jobs dispatched by the application are picked up by supervised workers

### Requirement: Work is dispatched only after its transaction commits
A job or notification dispatched inside a database transaction SHALL be queued only when that transaction commits, and SHALL NOT be queued when it rolls back (COM-08).

#### Scenario: Rolled-back invitation
- **WHEN** an invitation is created inside a transaction that is then rolled back
- **THEN** no invitation message is queued

#### Scenario: Committed support request
- **WHEN** a support request is saved and its transaction commits
- **THEN** the owners' notification is queued once

### Requirement: Queues are separated by priority
The system SHALL keep four queues, `assessments`, `notifications`, `default` and `bulk`, each served by its own workers so that work on one cannot wait behind another. Every job and queued notification SHALL name one of them (OPS-06, TEN-07, NFR-04).

#### Scenario: Notification placement
- **WHEN** an invitation message is queued
- **THEN** it goes on the `notifications` queue

#### Scenario: Bulk work does not delay notifications
- **WHEN** the `bulk` queue holds thousands of pending jobs
- **THEN** a newly queued notification is still picked up by the `notifications` workers without waiting for them

### Requirement: Every job limits its attempts and running time
Every job and queued notification SHALL declare how many times it may be tried, how long to wait between tries and how long one try may run. A try that runs longer SHALL be stopped and counted as failed (OPS-06).

#### Scenario: Missing declaration
- **WHEN** a job class without a timeout is added to the code base
- **THEN** the automated checks fail and name the class

#### Scenario: Retry after a temporary failure
- **WHEN** the passcode message service is briefly unavailable
- **THEN** the message job is tried again after its declared wait, up to its declared number of tries

### Requirement: Personal data is encrypted on the queue
A job or queued notification whose stored payload contains personal data, such as a name, mobile number, email address or passcode, SHALL be stored on the queue encrypted (OPS-06, SEC-10).

#### Scenario: Passcode message
- **WHEN** a sign-in passcode message is queued
- **THEN** the stored payload does not contain the passcode or the mobile number in readable form

#### Scenario: Support request notification
- **WHEN** the support access notification to an owner is queued
- **THEN** the stored payload does not contain the requester's name or the reason in readable form

### Requirement: Failed jobs are kept, reported and pruned
When a job fails for the last time, the system SHALL keep it as a failed job and write one structured error log entry naming the job, its queue, its organization if any and the exception class, without its payload or the exception message. Failed jobs SHALL be deleted 30 days after they failed (OPS-06).

#### Scenario: Final failure
- **WHEN** a file check fails on its last try
- **THEN** a failed job is kept and the log receives one error entry with the job name, the `default` queue, the file's organization and the exception class

#### Scenario: Log entry carries no personal data
- **WHEN** a passcode message job fails for the last time
- **THEN** its log entry contains neither the mobile number nor the passcode

#### Scenario: Retention
- **WHEN** the daily maintenance runs
- **THEN** failed jobs older than 30 days are deleted and newer ones are kept

### Requirement: Scheduled tasks run once and never overlap
Every scheduled task SHALL run on only one server when several run the scheduler, and SHALL NOT start while its previous run is still going. Long work SHALL be handed to a queue rather than run inside the scheduler (OPS-07).

#### Scenario: Two servers
- **WHEN** two servers run the scheduler at the time a daily task is due
- **THEN** the task runs once

#### Scenario: Unguarded task
- **WHEN** a scheduled task without the one-server or no-overlap guard is added
- **THEN** the automated checks fail and name the task
