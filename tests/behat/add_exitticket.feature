@mod @mod_exitticket
Feature: Add an Exit Tickets Plus activity to a course
  In order to collect feedback at the end of a class
  As a teacher
  I need to add an Exit Tickets Plus activity

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Teacher   | One      |
      | student1 | Student   | One      |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |

  @javascript
  Scenario: A teacher adds an empty Exit Ticket and a student opens it
    Given I log in as "teacher1"
    And I add a exitticket activity to course "Course 1" section "1" and I fill the form with:
      | Name | Ticket 1 |
    And I log out
    When I am on the "Ticket 1" "exitticket activity" page logged in as "student1"
    Then I should see "This exit ticket is not ready yet."

  Scenario: The plugin is listed in the plugins overview
    Given I log in as "admin"
    When I navigate to "Plugins > Plugins overview" in site administration
    Then I should see "Exit Tickets Plus"
    And I should see "mod_exitticket"
