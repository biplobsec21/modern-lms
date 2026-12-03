# Spec Delta

## ADDED Requirements

### Requirement: Queue status page
The platform console SHALL offer platform administrators a queues page showing, for each queue, the number of pending jobs, the estimated wait, and whether workers are running. It SHALL list failed jobs by job name, queue, organization, failure time and exception class, never their payload or exception message. Platform support and everyone else SHALL get "not found" (NFR-04).

#### Scenario: Administrator opens the page
- **WHEN** a platform administrator with confirmed two-factor authentication opens the queues page while 12 jobs wait on `notifications`
- **THEN** the page shows 12 pending jobs and an estimated wait for `notifications`, and every other queue with its own figures

#### Scenario: Workers stopped
- **WHEN** no workers are running
- **THEN** the page says so plainly

#### Scenario: Platform support
- **WHEN** a person with the platform support role opens the queues page
- **THEN** the answer is "not found"

#### Scenario: Organization owner
- **WHEN** an organization owner without a platform role opens the queues page
- **THEN** the answer is "not found"

#### Scenario: No personal data shown
- **WHEN** a failed passcode message job is listed
- **THEN** the page shows its name, queue, failure time and exception class, and not the mobile number or the passcode

### Requirement: Retrying and forgetting failed jobs
A platform administrator SHALL be able to retry a failed job, which queues it again and removes it from the failed list, or forget it, which deletes it. Each SHALL ask for confirmation and be recorded in the platform audit history with the job name and its identifier (AUD-06).

#### Scenario: Retry
- **WHEN** a platform administrator retries a failed file check and confirms
- **THEN** the job is queued again on its own queue, leaves the failed list, and one platform audit entry records the retry

#### Scenario: Forget
- **WHEN** a platform administrator forgets a failed job and confirms
- **THEN** the job is deleted and one platform audit entry records it

#### Scenario: Already gone
- **WHEN** a platform administrator retries a failed job that another administrator has just forgotten
- **THEN** the page reports that the job no longer exists and nothing is recorded
