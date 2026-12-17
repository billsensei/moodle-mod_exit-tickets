@mod @mod_exitticket @javascript @_file_upload
Feature: Write the questions of an Exit Tickets Plus activity
  In order to ask students about a class
  As a teacher
  I need to add, order and delete questions with media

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
    And the following "activities" exist:
      | activity   | name     | course |
      | exitticket | Ticket 1 | C1     |

  Scenario: Add three questions with audio, video and an image
    Given I am on the "Ticket 1" "exitticket activity" page logged in as "teacher1"
    And I click on "Edit questions" "link" in the "region-main" "region"
    And I click on "Add question" "link"
    And I set the following fields to these values:
      | Question type | Multiple choice, one answer |
      | Question text | Which word did you hear?    |
      | Option 1      | ship                        |
      | Option 2      | sheep                       |
    And I upload "mod/exitticket/tests/fixtures/sound.mp3" file to "Media file" filemanager
    And I press "Save changes"
    And I should see "sound.mp3"
    And I click on "Add question" "link"
    And I set the following fields to these values:
      | Question type         | Scale 1 to 5                |
      | Question text         | How clear was the video?    |
      | Label for 1 (low end) | Not clear                   |
      | Label for 5 (high end) | Very clear                 |
    And I upload "mod/exitticket/tests/fixtures/clip.mp4" file to "Media file" filemanager
    And I press "Save changes"
    And I click on "Add question" "link"
    And I set the following fields to these values:
      | Question type | Yes / No                |
      | Question text | Do you know this place? |
    And I upload "mod/exitticket/tests/fixtures/picture.jpg" file to "Media file" filemanager
    When I press "Save changes"
    Then I should see "Describe the image for students who cannot see it."
    And I set the field "Alt text or description" to "A coloured test pattern"
    And I press "Save changes"
    And I should see "sound.mp3"
    And I should see "clip.mp4"
    And I should see "picture.jpg"

  Scenario: Edit, reorder and delete questions
    Given the following "mod_exitticket > questions" exist:
      | exitticket | questiontext    |
      | Ticket 1   | Alpha question  |
      | Ticket 1   | Bravo question  |
    And I am on the "Ticket 1" "exitticket activity" page logged in as "teacher1"
    And I click on "Edit questions" "link" in the "region-main" "region"
    When I click on "Move down question 1" "link"
    Then "Bravo question" "text" should appear before "Alpha question" "text"
    And I click on "Edit question 1" "link"
    And I set the field "Question text" to "Charlie question"
    And I press "Save changes"
    And I should see "Charlie question"
    And I click on "Delete question 1" "link"
    And I press "Continue"
    And I should not see "Charlie question"
    And I should see "Alpha question"

  Scenario: A started ticket is locked
    Given the following "mod_exitticket > questions" exist:
      | exitticket | questiontext   |
      | Ticket 1   | Alpha question |
    And the following "mod_exitticket > attempts" exist:
      | exitticket | user     |
      | Ticket 1   | student1 |
    And I am on the "Ticket 1" "exitticket activity" page logged in as "teacher1"
    When I click on "Edit questions" "link" in the "region-main" "region"
    Then I should see "Questions cannot be deleted"
    And "Delete question 1" "link" should not exist
    And I click on "Edit question 1" "link"
    And I should see "earlier answers may no longer match the question"
    And "select[name=qtype]" "css_element" should not exist
