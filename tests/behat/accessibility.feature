@mod @mod_exitticket @javascript @accessibility
Feature: Exit ticket pages are accessible
  In order to use exit tickets with assistive technology
  As anyone in a course
  I need every page to pass automated accessibility checks

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Teacher  |
      | student1 | Sam       | Student  |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activities" exist:
      | activity   | name   | course | idnumber |
      | exitticket | Ticket | C1     | et1      |
    And the following "mod_exitticket > questions" exist:
      | exitticket | qtype       | questiontext    | options      | scalelow | scalehigh |
      | Ticket     | multichoice | Which word?     | ["a","b"]    |          |           |
      | Ticket     | multiselect | Which skills?   | ["c","d"]    |          |           |
      | Ticket     | scale       | How clear?      |              | Low      | High      |
      | Ticket     | yesno       | Was it fun?     |              |          |           |
      | Ticket     | shorttext   | What was hard?  |              |          |           |

  Scenario: The student's pages
    Given I am on the "Ticket" "exitticket activity" page logged in as student1
    Then the page should meet accessibility standards
    And I press "Submit"
    And I should see "Your answers were not sent."
    And the page should meet accessibility standards
    And I click on "a" "radio"
    And I click on "c" "checkbox"
    And I click on "3" "radio"
    And I click on "Yes" "radio"
    And I set the field "Your answer" to "Nothing"
    And I press "Submit"
    And I should see "Thank you"
    And the page should meet accessibility standards

  Scenario: The teacher's pages
    Given I am on the "Ticket" "exitticket activity" page logged in as teacher1
    Then the page should meet accessibility standards
    And I follow "View responses"
    And the page should meet accessibility standards
    And I follow "Summary"
    And the page should meet accessibility standards
    And I follow "Individual"
    And the page should meet accessibility standards
    And I am on the "Ticket" "exitticket activity" page
    And I click on "Show QR code" "link" in the "region-main" "region"
    And the page should meet accessibility standards
    And I am on the "Ticket" "exitticket activity" page
    And I click on "Edit questions" "link" in the "region-main" "region"
    And the page should meet accessibility standards
    And I click on "Edit question 1" "link"
    And I should see "Question type"
    And the page should meet accessibility standards

  # The two settings do nothing before Moodle 5.3, which added dark mode.
  Scenario: The student's and teacher's pages in dark mode
    Given the following config values are set as admin:
      | enablecolourmodes | 1    | theme_boost |
      | defaultcolourmode | dark | theme_boost |
    And I am on the "Ticket" "exitticket activity" page logged in as student1
    Then the page should meet accessibility standards
    And I press "Submit"
    And the page should meet accessibility standards
    And I log out
    And I am on the "Ticket" "exitticket activity" page logged in as teacher1
    And the page should meet accessibility standards
    And I follow "View responses"
    And the page should meet accessibility standards
    And I follow "Summary"
    And the page should meet accessibility standards
    And I am on the "Ticket" "exitticket activity" page
    And I click on "Show QR code" "link" in the "region-main" "region"
    And the page should meet accessibility standards
