@mod @mod_exitticket
Feature: Answer an Exit Tickets Plus activity
  In order to give feedback at the end of a class
  As a student
  I need to answer the questions and send them once

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Teacher   | One      |
      | student1 | Taro      | Yamada   |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activities" exist:
      | activity   | name          | course | timeopen   | timeclose  |
      | exitticket | Ticket 1      | C1     |            |            |
      | exitticket | Closed ticket | C1     |            | 1000000000 |
      | exitticket | Later ticket  | C1     | 4000000000 |            |
    And the following "mod_exitticket > questions" exist:
      | exitticket    | qtype       | questiontext           | options          | scalelow | scalehigh | required |
      | Ticket 1      | multichoice | Which word was it?     | ["ship","sheep"] |          |           | 1        |
      | Ticket 1      | multiselect | Which did you practise? | ["reading","speaking"] |    |           | 1        |
      | Ticket 1      | scale       | How well did you understand? |            | Not at all | Very well | 1      |
      | Ticket 1      | yesno       | Will you review this?  |                  |          |           | 1        |
      | Ticket 1      | shorttext   | What was difficult?    |                  |          |           | 0        |
      | Closed ticket | yesno       | Old question           |                  |          |           | 1        |
      | Later ticket  | yesno       | Future question        |                  |          |           | 1        |

  Scenario: Answer all five types without JavaScript
    Given I am on the "Ticket 1" "exitticket activity" page logged in as "student1"
    And I should see "Answering as: Taro Yamada"
    And I set the field "sheep" to "1"
    And I set the field "speaking" to "1"
    And I set the field with xpath "//div[contains(@class, 'mod_exitticket-scale')]//input[@value='4']" to "4"
    And I set the field "Yes" to "1"
    And I set the field "Your answer" to "Long vowels"
    And I press "Submit"
    Then I should see "Thank you"
    And I should see "Your answers have been sent."
    And I should not see "Long vowels"
    And I am on the "Ticket 1" "exitticket activity" page
    And I should see "You have already submitted this exit ticket."

  @javascript
  Scenario: Answer on a phone-sized screen
    Given I change viewport size to "320x640"
    And I am on the "Ticket 1" "exitticket activity" page logged in as "student1"
    # Moodle 5.3 puts a course navigation footer on activity pages, which would cover Submit.
    And ".course-linear-navigation-footer-content" "css_element" should not exist
    # local_accessibility does nothing on these layouts, so students who need it would lose it on this page.
    And "body.pagelayout-embedded, body.pagelayout-popup, body.pagelayout-frametop" "css_element" should not exist
    And I hover "sheep" "radio"
    And I click on "sheep" "radio"
    And I hover "speaking" "checkbox"
    And I click on "speaking" "checkbox"
    And I hover "//input[@type='radio' and @value='4' and ancestor::*[contains(@class, 'mod_exitticket-scale')]]" "xpath_element"
    And I click on "//input[@type='radio' and @value='4' and ancestor::*[contains(@class, 'mod_exitticket-scale')]]" "xpath_element"
    And I hover "Yes" "radio"
    And I click on "Yes" "radio"
    And I set the field "Your answer" to "Long vowels"
    And I press "Submit"
    Then I should see "Thank you"
    And I should see "Your answers have been sent."
    And I should not see "Long vowels"

  Scenario: Missing answers are listed and entered answers are kept
    Given I am on the "Ticket 1" "exitticket activity" page logged in as "student1"
    And I set the field "Your answer" to "Long vowels"
    And I set the field "sheep" to "1"
    When I press "Submit"
    Then I should see "Your answers were not sent."
    And I should see "Question 2: Answer this question."
    And I should not see "Question 1: Answer this question."
    And the field "Your answer" matches value "Long vowels"
    And I should not see "Thank you"

  Scenario: Closed and not yet open tickets say so
    Given I am on the "Closed ticket" "exitticket activity" page logged in as "student1"
    And I should see "This exit ticket closed on"
    And I should not see "Old question"
    When I am on the "Later ticket" "exitticket activity" page
    Then I should see "This exit ticket opens on"
    And I should not see "Future question"

  Scenario: A teacher previews without creating an attempt
    Given I am on the "Ticket 1" "exitticket activity" page logged in as "teacher1"
    When I click on "Preview" "link"
    Then I should see "Preview: nothing you enter here is saved."
    And I should see "Which word was it?"
    And the "Submit" "button" should be disabled
    And I am on the "Ticket 1" "exitticket activity" page
    And I click on "Edit questions" "link" in the "region-main" "region"
    And "Delete question 1" "link" should exist
