@mod @mod_exitticket
Feature: Exit ticket responses
  In order to see what students understood
  As a teacher
  I need to read the answers and let a student try again

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Teacher  |
      | marker1  | Max       | Marker   |
      | student1 | Sam       | Aoki     |
      | student2 | Sue       | Baba     |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | marker1  | C1     | teacher        |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
    And the following "activities" exist:
      | activity   | name   | course | idnumber |
      | exitticket | Ticket | C1     | et1      |
    And the following "mod_exitticket > questions" exist:
      | exitticket | qtype     | questiontext    |
      | Ticket     | shorttext | What was hard?  |
    And I am on the "Ticket" "exitticket activity" page logged in as student1
    And I set the field "Your answer" to "<b>Long vowels</b>"
    And I press "Submit"
    And I log out

  Scenario: A teacher reads the three tabs and resets a student
    Given I am on the "Ticket" "exitticket activity" page logged in as teacher1
    When I follow "View responses"
    Then I should see "1 of 2 students submitted"
    And I should see "Submitted" in the "Sam Aoki" "table_row"
    And I should see "Not started" in the "Sue Baba" "table_row"
    And "Reset the ticket for Sue Baba" "link" should not exist
    And I follow "Summary"
    And I should see "Answered: 1"
    And I should see "<b>Long vowels</b>"
    And I follow "Individual"
    And I should see "<b>Long vowels</b>" in the "Sam Aoki" "table_row"
    And I follow "Participants"
    And I follow "Reset the ticket for Sam Aoki"
    And I should see "Their answers are deleted"
    And I press "Reset"
    And I should see "The ticket has been reset for Sam Aoki."
    And I should see "0 of 2 students submitted"
    And I should see "Not started" in the "Sam Aoki" "table_row"

  Scenario: A non-editing teacher cannot reset
    Given I am on the "Ticket" "exitticket activity" page logged in as marker1
    When I follow "View responses"
    Then I should see "Submitted" in the "Sam Aoki" "table_row"
    And "Reset the ticket for Sam Aoki" "link" should not exist

  Scenario: In separate groups a teacher sees only their own group
    Given the following "groups" exist:
      | name    | course | idnumber |
      | Group A | C1     | GA       |
      | Group B | C1     | GB       |
    And the following "group members" exist:
      | user     | group |
      | marker1  | GB    |
      | student2 | GB    |
      | student1 | GA    |
    And the following "activities" exist:
      | activity   | name    | course | idnumber | groupmode |
      | exitticket | Grouped | C1     | et2      | 1         |
    When I am on the "Grouped" "exitticket activity" page logged in as marker1
    And I follow "View responses"
    Then I should see "0 of 1 students submitted"
    And I should see "Sue Baba"
    And I should not see "Sam Aoki"
