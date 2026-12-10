# Changes in 1.2.0

- New: **Public link**. An anonymous ticket can also be answered without logging in. Tick *Public link* in the settings; the QR code page then shows a link with a random code, students scan it and answer, and the teacher can switch it off or make a new link (the old one stops working). One answer per browser (a cookie, so approximate), at most 500 responses and 120 a minute. Answers are stored exactly like logged-in anonymous ones, with no user, attempt, time or log entry, and are mixed in the same results (shown from three responses). The report works with no student enrolled.
- The link works only while the ticket is open and its activity, section and course are visible, and not when the activity has an access restriction. It is not copied by backup, restore or duplication. The page uses no Moodle theme or session, and its pictures, sound and video come through `public_file.php`, which works only with the link.
- Fixed: pictures and files in an activity description (intro) now display; before, they were refused.
- The settings form's anonymous choice is now also fixed once anyone has answered through the public link; the question list locks then too.
- Database: `exitticket.publiclink` and `exitticket.publictoken` (unique) added, and a cache definition for the answer rate limit. The upgrade is automatic.
