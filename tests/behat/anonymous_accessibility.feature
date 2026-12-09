@mod @mod_exitticket @javascript @accessibility
Feature: Anonymous exit ticket pages are accessible
  In order to use anonymous exit tickets with assistive technology
  As anyone in a course
  I need the pages that are specific to an anonymous ticket to pass automated accessibility checks

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Teacher  |
      | student1 | Sam       | Aoki     |
      | student2 | Sue       | Baba     |
      | student3 | Sho       | Chiba    |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
      | student3 | C1     | student        |
    And the following "activities" exist:
      | activity   | name | course | idnumber | anonymous |
      | exitticket | Anon | C1     | et1      | 1         |
    And the following "mod_exitticket > questions" exist:
      | exitticket | qtype     | questiontext   |
      | Anon       | shorttext | What was hard? |

  Scenario: The student's and teacher's pages while few students have submitted
    Given I am on the "Anon" "exitticket activity" page logged in as student1
    Then I should see "This ticket is anonymous."
    And the page should meet accessibility standards
    And I set the field "Your answer" to "Long vowels"
    And I press "Submit"
    And I should see "Your answers have been sent."
    And the page should meet accessibility standards
    And I log out
    And I am on the "Anon" "exitticket activity" page logged in as teacher1
    And I should see "This ticket is anonymous"
    And the page should meet accessibility standards
    And I follow "View responses"
    And I should see "1 of 3 students submitted"
    And the page should meet accessibility standards
    And I follow "Summary"
    And I should see "Answers appear once at least 3 students have submitted"
    And the page should meet accessibility standards
    And I am on the "Anon" "exitticket activity editing" page
    And I should see "Anonymous responses"
    And the page should meet accessibility standards

  # The two settings do nothing before Moodle 5.3, which added dark mode.
  Scenario: The responses of an anonymous ticket, with dark mode where Moodle has it
    Given the following config values are set as admin:
      | enablecolourmodes | 1    | theme_boost |
      | defaultcolourmode | dark | theme_boost |
    And I am on the "Anon" "exitticket activity" page logged in as student1
    And I set the field "Your answer" to "Long vowels"
    And I press "Submit"
    And I log out
    And I am on the "Anon" "exitticket activity" page logged in as student2
    And I set the field "Your answer" to "Katakana"
    And I press "Submit"
    And I log out
    And I am on the "Anon" "exitticket activity" page logged in as student3
    And the page should meet accessibility standards
    And I set the field "Your answer" to "Kanji"
    And I press "Submit"
    And I log out
    When I am on the "Anon" "exitticket activity" page logged in as teacher1
    And I follow "View responses"
    Then I should see "3 of 3 students submitted"
    And the page should meet accessibility standards
    And I follow "Summary"
    And I should see "Answered: 3"
    And the page should meet accessibility standards
    And I follow "Individual"
    And I should see "Kanji" in the "table.mod_exitticket-individual" "css_element"
    And the page should meet accessibility standards
