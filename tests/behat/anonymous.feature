@mod @mod_exitticket
Feature: Anonymous exit tickets
  In order to ask questions students answer more honestly
  As a teacher
  I need a ticket whose answers cannot be traced to names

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
      | activity   | name   | course | idnumber | anonymous |
      | exitticket | Anon   | C1     | et1      | 1         |
      | exitticket | Named  | C1     | et2      | 0         |
    And the following "mod_exitticket > questions" exist:
      | exitticket | qtype     | questiontext   |
      | Anon       | shorttext | What was hard? |
      | Named      | shorttext | What was hard? |

  Scenario: A teacher makes a ticket anonymous in its settings
    Given I am on the "Named" "exitticket activity editing" page logged in as teacher1
    When I set the following fields to these values:
      | Anonymous responses | 1 |
    And I press "Save and display"
    Then I should see "This ticket is anonymous: answers are not linked to names."

  Scenario: A student is told the ticket is anonymous and is not shown their name
    When I am on the "Anon" "exitticket activity" page logged in as student1
    Then I should see "This ticket is anonymous. Your teacher will see that you submitted it, but not which answers are yours."
    And I should not see "Answering as"
    And I set the field "Your answer" to "Long vowels"
    And I press "Submit"
    And I should see "Your answers have been sent."

  Scenario: A teacher sees who submitted but not whose answers they are
    Given I am on the "Anon" "exitticket activity" page logged in as student1
    And I set the field "Your answer" to "Long vowels"
    And I press "Submit"
    And I log out
    And I am on the "Anon" "exitticket activity" page logged in as student2
    And I set the field "Your answer" to "Katakana"
    And I press "Submit"
    And I log out
    And I am on the "Anon" "exitticket activity" page logged in as student3
    And I set the field "Your answer" to "Kanji"
    And I press "Submit"
    And I log out
    When I am on the "Anon" "exitticket activity" page logged in as teacher1
    And I follow "View responses"
    Then I should see "3 of 3 students submitted"
    And I should see "This ticket is anonymous. You can see who has submitted, but not which answers are theirs."
    And I should see "Submitted" in the "Sam Aoki" "table_row"
    And I should not see "Submitted at"
    And I should not see "Time taken"
    And "Reset the ticket for Sam Aoki" "link" should not exist
    And I follow "Summary"
    And I should see "Answered: 3"
    And I should see "Long vowels"
    And I should see "Katakana"
    And I should see "Kanji"
    And I follow "Individual"
    And I should see "Response" in the "table.mod_exitticket-individual" "css_element"
    And I should not see "Status" in the "table.mod_exitticket-individual" "css_element"
    And I should see "Long vowels" in the "table.mod_exitticket-individual" "css_element"
    And I should see "Katakana" in the "table.mod_exitticket-individual" "css_element"
    And I should see "Kanji" in the "table.mod_exitticket-individual" "css_element"
    And I should not see "Sam Aoki" in the "table.mod_exitticket-individual" "css_element"
    And I should not see "Sue Baba" in the "table.mod_exitticket-individual" "css_element"
    And "Download CSV" "link" should exist

  Scenario: Answers wait until enough students have submitted
    Given I am on the "Anon" "exitticket activity" page logged in as student1
    And I set the field "Your answer" to "Long vowels"
    And I press "Submit"
    And I log out
    And I am on the "Anon" "exitticket activity" page logged in as student2
    And I set the field "Your answer" to "Katakana"
    And I press "Submit"
    And I log out
    When I am on the "Anon" "exitticket activity" page logged in as teacher1
    And I follow "View responses"
    And I follow "Summary"
    Then I should see "2 of 3 students submitted"
    And I should see "Answers appear once at least 3 students have submitted"
    And I should not see "Long vowels"
    And I should not see "Katakana"
    And "Download CSV" "link" should not exist

  Scenario: The setting cannot be changed once a student has started
    Given the following "mod_exitticket > attempts" exist:
      | exitticket | user     |
      | Anon       | student1 |
    When I am on the "Anon" "exitticket activity editing" page logged in as teacher1
    Then the "Anonymous responses" "checkbox" should be disabled
    And I should see "This cannot be changed now that a student has opened the ticket."

  Scenario: A named ticket is unchanged
    Given I am on the "Named" "exitticket activity" page logged in as student1
    And I should see "Answering as: Sam Aoki"
    And I set the field "Your answer" to "Long vowels"
    And I press "Submit"
    And I log out
    When I am on the "Named" "exitticket activity" page logged in as teacher1
    And I follow "View responses"
    Then I should see "Submitted at"
    And "Reset the ticket for Sam Aoki" "link" should exist
    And I follow "Individual"
    And I should see "Long vowels" in the "Sam Aoki" "table_row"
