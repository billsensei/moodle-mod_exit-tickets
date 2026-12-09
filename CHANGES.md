# Changes in 1.0.1

- Works with the Accessibility plugin (local_accessibility): the student ticket and the QR code
  page now use Moodle's standard page layout, because that plugin does nothing on the "embedded"
  layout, and its text size, colour and spacing settings were lost on these pages. Moodle's top
  bar and breadcrumb now show above the ticket.
- Fixed: the plugin's "hide images" and "dim images" settings hid or faded the QR code. It now
  stays fully visible.
