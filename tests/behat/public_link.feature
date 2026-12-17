@mod @mod_exitticket
Feature: Answer an anonymous exit ticket without logging in
  In order to collect answers from students who have no account or are not logged in
  As a teacher
  I need a public link that takes anonymous answers

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Teacher  |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And the following "activities" exist:
      | activity   | name   | course | idnumber | anonymous | publiclink | publictoken                      |
      | exitticket | Public | C1     | et1      | 1         | 1          | 0123456789abcdef0123456789abcdef |
      | exitticket | Off    | C1     | et2      | 1         | 0          |                                  |
      | exitticket | Named  | C1     | et3      | 0         | 0          |                                  |
    And the following "mod_exitticket > questions" exist:
      | exitticket | qtype     | questiontext   |
      | Public     | shorttext | What was hard? |
      | Off        | shorttext | What was hard? |
      | Named      | shorttext | What was hard? |

  Scenario: A ticket with no description can be answered without logging in
    # The generator always writes a description, even for an empty table cell, so clear it in the settings form.
    Given I am on the "Public" "exitticket activity editing" page logged in as teacher1
    And I set the field "Description" to ""
    And I press "Save and display"
    And I log out
    When I visit "/mod/exitticket/public.php?t=0123456789abcdef0123456789abcdef"
    Then I should see "What was hard?"
    And I set the field "Your answer" to "Short vowels"
    And I press "Submit"
    And I should see "Your answers have been sent."

  Scenario: Someone who is not logged in answers once from a browser
    When I visit "/mod/exitticket/public.php?t=0123456789abcdef0123456789abcdef"
    Then I should see "You do not need to log in. Your answers are not linked to you in any way."
    And I should not see "Answering as"
    And I press "Submit"
    And I should see "Answer this question."
    And I set the field "Your answer" to "Long vowels"
    And I press "Submit"
    And I should see "Your answers have been sent."
    And I visit "/mod/exitticket/public.php?t=0123456789abcdef0123456789abcdef"
    And I should see "You have already answered from this device. Thank you."
    And I should not see "Your answer"

  @javascript
  Scenario: The activity and QR code pages count public answers, also after the link is switched off
    Given the following "mod_exitticket > anonymous responses" exist:
      | exitticket | answer        |
      | Public     | Long vowels   |
    When I am on the "Public" "exitticket activity" page logged in as teacher1
    Then I should see "Answers appear once there are at least 3 responses, including those from the public link. So far: 1"
    And I follow "Show QR code"
    And I should see "So far: 1"
    Given the following "mod_exitticket > anonymous responses" exist:
      | exitticket | answer        |
      | Public     | Short vowels  |
      | Public     | Pitch accent  |
    When I am on the "Public" "exitticket activity editing" page
    And I set the field "Public link" to "0"
    And I press "Save and display"
    Then I should see "Responses in all, including those from the public link: 3"
    # The course has no students, and the report still shows the answers.
    And I follow "View responses"
    And I should see "Responses in all, including those from the public link: 3"
    And I should not see "There are no students to show."
    And I follow "Participants"
    And I should see "There are no students to show."

  Scenario: A link that is off, wrong or for another kind of ticket opens nothing
    When I visit "/mod/exitticket/public.php?t=ffffffffffffffffffffffffffffffff"
    Then I should see "This link is not active."
    And I should not see "What was hard?"
    And I visit "/mod/exitticket/public.php?t=not-a-code"
    And I should see "This link is not active."

  @javascript
  Scenario: The link stops working when the teacher switches it off
    Given I am on the "Public" "exitticket activity editing" page logged in as teacher1
    When I set the field "Public link" to "0"
    And I press "Save and display"
    And I log out
    And I visit "/mod/exitticket/public.php?t=0123456789abcdef0123456789abcdef"
    Then I should see "This link is not active."

  Scenario: A teacher turns on the public link and shows its QR code
    Given I am on the "Off" "exitticket activity editing" page logged in as teacher1
    When I set the field "Public link" to "1"
    And I press "Save and display"
    Then I should see "Public link: on. Students can answer without logging in."
    And I follow "Show QR code"
    And I should see "This code opens the public link. Students do not need to log in."
    And I should see "/mod/exitticket/public.php?t="
    And I should see "Students who log in can use this address instead"

  @javascript
  Scenario: Only an anonymous ticket can have a public link
    Given I am on the "Named" "exitticket activity editing" page logged in as teacher1
    Then the field "Anonymous responses" matches value "0"
    And the "Public link" "field" should be disabled

  Scenario: A new link makes the old one stop working
    Given I am on the "Public" "exitticket activity" page logged in as teacher1
    And I follow "Show QR code"
    And I should see "0123456789abcdef0123456789abcdef"
    When I press "Make a new link"
    Then I should see "There is a new public link. The old one no longer works."
    And I should not see "0123456789abcdef0123456789abcdef"
    And I log out
    And I visit "/mod/exitticket/public.php?t=0123456789abcdef0123456789abcdef"
    And I should see "This link is not active."

  Scenario: The teacher sees public answers even when no student is enrolled
    Given the following "mod_exitticket > anonymous responses" exist:
      | exitticket | answer      |
      | Public     | Katakana    |
      | Public     | Kanji       |
    And I visit "/mod/exitticket/public.php?t=0123456789abcdef0123456789abcdef"
    And I set the field "Your answer" to "Long vowels"
    And I press "Submit"
    And I log in as "teacher1"
    When I am on the "Public" "exitticket activity" page
    And I follow "View responses"
    Then I should see "Responses in all, including those from the public link: 3"
    And I should not see "There are no students to show."
    And I follow "Individual"
    And I should see "Long vowels"
    And I should see "Katakana"
    And I should not see "Terry" in the "region-main" "region"

  Scenario: Public answers alone are not shown until three have come in
    Given the following "mod_exitticket > anonymous responses" exist:
      | exitticket | answer   |
      | Public     | Katakana |
    When I log in as "teacher1"
    And I am on the "Public" "exitticket activity" page
    And I follow "View responses"
    And I follow "Individual"
    Then I should see "Responses in all, including those from the public link: 1"
    And I should not see "Katakana"

  Scenario: A ticket that has closed does not take public answers
    Given the following "activities" exist:
      | activity   | name   | course | idnumber | anonymous | publiclink | publictoken                      | timeclose      |
      | exitticket | Closed | C1     | et4      | 1         | 1          | fedcba9876543210fedcba9876543210 | ##yesterday## |
    When I visit "/mod/exitticket/public.php?t=fedcba9876543210fedcba9876543210"
    Then I should see "This exit ticket closed on"
    And I should not see "Submit"
