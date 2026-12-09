@mod @mod_exitticket
Feature: Exit tickets work with completion, dates and duplication
  In order to use an exit ticket like any other activity
  As a teacher
  I need completion, dates and copies to work

  Background:
    Given the following "courses" exist:
      | fullname | shortname | enablecompletion |
      | Course 1 | C1        | 1                |
    And the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Teacher  |
      | student1 | Sam       | Student  |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activities" exist:
      | activity   | name   | course | idnumber | completion | completionsubmit | timeclose     |
      | exitticket | Ticket | C1     | et1      | 2          | 1                | ##+1 week##   |
    And the following "mod_exitticket > questions" exist:
      | exitticket | qtype | questiontext |
      | Ticket     | yesno | Was it fun?  |

  @javascript
  Scenario: Submitting completes the activity
    Given I am on the "Course 1" course page logged in as student1
    And I should see "Closes:"
    And the "Submit the exit ticket" completion condition of "Ticket" is displayed as "todo"
    When I am on the "Ticket" "exitticket activity" page
    And I click on "Yes" "radio"
    And I press "Submit"
    And I am on "Course 1" course homepage
    Then the "Submit the exit ticket" completion condition of "Ticket" is displayed as "done"

  @javascript
  Scenario: A teacher duplicates a ticket with its questions
    Given I am on the "Course 1" course page logged in as teacher1
    And I turn editing mode on
    When I duplicate "Ticket" activity
    Then I should see "Ticket (copy)"
    And I am on the "Ticket (copy)" "exitticket activity" page
    And I should see "Questions: 1"

  @javascript
  Scenario: Course reset deletes the answers and unlocks the questions
    # Core's course reset warns in a course with no grade items at all, and exit tickets have none.
    Given the following "grade items" exist:
      | itemname    | course |
      | Manual item | C1     |
    And I am on the "Ticket" "exitticket activity" page logged in as student1
    And I click on "Yes" "radio"
    And I press "Submit"
    And I log out
    And I log in as "teacher1"
    And I am on the "Course 1" "reset" page
    And I should see "Delete all exit ticket answers"
    When I click on "Reset course" "button"
    And I click on "Reset course" "button" in the "Reset course?" "dialogue"
    Then I should see "Done" in the "Delete all exit ticket answers" "table_row"
    And I am on the "Ticket" "exitticket activity" page
    And I click on "Edit questions" "link" in the "region-main" "region"
    And I should see "Was it fun?"
    And I should not see "Students have already started this ticket"
