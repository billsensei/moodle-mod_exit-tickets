# Changes in 1.1.0

- New: **Anonymous responses** setting. The teacher still sees who has submitted, but the answers are stored with no link to the student: no user, no attempt, no time, only a random code that groups one response. Responses show as "Response 1, 2, 3..." in an order that does not follow who submitted first, and only once at least three students have submitted.
- An anonymous ticket tells students it is anonymous instead of showing their name, shows no submission time or duration in the report, has no per-student reset, and its results are not split by group (in separate groups mode only teachers who can access all groups see them). The setting cannot be changed once a student has opened the ticket.
- Backup, restore, course reset, deleting the activity and the privacy provider handle anonymous answers.
- Database: `exitticket.anonymous` and `exitticket_answer.responsekey` added; the unique index of answers now includes the key. The upgrade is automatic.
