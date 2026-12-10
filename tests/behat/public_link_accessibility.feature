@mod @mod_exitticket @javascript @accessibility
Feature: The public link pages are accessible
  In order to let every student answer without logging in
  As anyone with the link
  I need the public page and the QR page that shows it to pass automated accessibility checks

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
    And the following "mod_exitticket > questions" exist:
      | exitticket | qtype     | questiontext   | scalelow | scalehigh | required |
      | Public     | shorttext | What was hard? |          |           | 1        |
      | Public     | scale     | How clear?     | Lost     | Clear     | 0        |

  Scenario: The public page, with an error, after answering and when the link is off
    When I visit "/mod/exitticket/public.php?t=0123456789abcdef0123456789abcdef"
    Then the page should meet accessibility standards
    And I press "Submit"
    And I should see "Answer this question."
    And the page should meet accessibility standards
    And I set the field "Your answer" to "Long vowels"
    And I press "Submit"
    And I should see "Your answers have been sent."
    And the page should meet accessibility standards
    And I visit "/mod/exitticket/public.php?t=ffffffffffffffffffffffffffffffff"
    And I should see "This link is not active."
    And the page should meet accessibility standards

  Scenario: The QR page of a ticket with a public link
    Given I am on the "Public" "exitticket activity" page logged in as teacher1
    When I follow "Show QR code"
    Then I should see "This code opens the public link."
    And the page should meet accessibility standards
