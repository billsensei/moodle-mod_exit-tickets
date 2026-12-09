# Changes in 1.1.1

- Accessibility: the links in the question list are now named "Edit question 1", "Move up question 1", "Move down question 1" and "Delete question 1" for screen readers (new string `questionnumbersuffix`). Only the hidden part of the link text changed.
- Tests and CI only otherwise: a check that the report's query count does not grow with the number of students, accessibility checks for anonymous ticket pages, and a stricter CI matrix (each branch's lowest database, MariaDB 11.4 on 5.3, SCSS deprecation check). The download now checks the full-names permission once instead of once per row. No database change.
