# Changes in 1.2.1

- Changed: the plugin is now called Exit Tickets Plus. The component is still `mod_exitticket`, so existing activities and data are unaffected.
- Fixed: the public link's limit of 120 answers a minute now counts each minute on its own. Before, it went on counting while answers kept arriving less than a minute apart, so a large class could be refused.
- Fixed: restoring a backup never switches on a public link, even if the backup file was edited to hold one.
- Fixed: students can no longer fetch a question's picture, sound or video by its address before the ticket opens or after it closes.
- Fixed: a scale label over 100 characters shows a message instead of a database error.
- Fixed: the student's name is escaped in the message shown after a reset.
