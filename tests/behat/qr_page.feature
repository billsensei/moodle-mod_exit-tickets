@mod @mod_exitticket
Feature: Show the Exit Tickets Plus QR code
  In order to collect feedback at the end of a class
  As a teacher
  I need to show a code that students can scan

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Teacher   | One      |
      | student1 | Taro      | Yamada   |
      | student2 | Hana      | Sato     |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
    And the following "activities" exist:
      | activity   | name         | course |
      | exitticket | Ticket 1     | C1     |
      | exitticket | Empty ticket | C1     |
    And the following "mod_exitticket > questions" exist:
      | exitticket | qtype | questiontext          |
      | Ticket 1   | yesno | Will you review this? |

  Scenario: The count follows students' submissions
    Given I am on the "Ticket 1" "exitticket activity" page logged in as "student1"
    And I set the field "Yes" to "1"
    And I press "Submit"
    And I log out
    When I am on the "Ticket 1" "exitticket activity" page logged in as "teacher1"
    Then I should see "1 of 2 students submitted"
    And I follow "Show QR code"
    And I should see "Scan to answer the exit ticket"
    And I should see "/mod/exitticket/view.php?id="
    And I should see "1 of 2 students submitted"
    And "//*[local-name()='svg' and @aria-label='QR code that opens the exit ticket']" "xpath_element" should exist

  Scenario: An empty ticket is flagged on the QR page
    Given I am on the "Empty ticket" "exitticket activity" page logged in as "teacher1"
    When I follow "Show QR code"
    Then I should see "Students cannot answer until you add a question."

  @javascript @accessibility
  Scenario: Copy and print buttons appear with JavaScript
    Given I am on the "Ticket 1" "exitticket activity" page logged in as "teacher1"
    When I follow "Show QR code"
    Then "Copy link" "button" should be visible
    And "Print" "button" should be visible
    And ".course-linear-navigation-footer-content" "css_element" should not exist
    # local_accessibility does nothing on these layouts, so a teacher who needs it would lose it on this page.
    And "body.pagelayout-embedded, body.pagelayout-popup, body.pagelayout-frametop" "css_element" should not exist
    # Moodle's breadcrumb, title and tabs would push the projected code below the fold.
    And "#page-header" "css_element" should not be visible
    And the page should meet accessibility standards
    And I click on "Copy link" "button"
    And I should see "Text copied to clipboard"
