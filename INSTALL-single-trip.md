# Single trip page: install

## 1. Copy the new files (whole files, all new)
- single-trip.php
- inc/trip-details.php   (Trip page box in the editor, data helpers)
- inc/trip-page.php      (front-end assets, icons, altitude chart)
- css/trip.css           (front end, trip pages only)
- css/trip-admin.css     (wp-admin, Trip editor only)
- js/trip.js             (front end, trip pages only)
- js/trip-admin.js       (wp-admin, Trip editor only)

## 2. functions.php: add two lines
Find:
    require TREKWAYS_DIR . '/inc/footer.php';
Add right after it:
    require TREKWAYS_DIR . '/inc/trip-details.php';
    require TREKWAYS_DIR . '/inc/trip-page.php';

## 3. inc/booking.php: replace the whole file
Edits are in five places, so the full file is included. What changed:
- honeypot field (tw_website) blocks simple spam bots
- booking_type now accepts inquiry as well as departure and custom
- admin email label QUICK INQUIRY, customer subject "Inquiry received" for inquiries
- if no page with slug thank-you exists, it sends the visitor back to the trip
  page with a green "request is in" notice instead of a 404
- error redirect strips old booking/ref query args

## 4. After uploading
- Trips now open in the classic editor (the block editor hides meta boxes in a
  collapsed drawer). To undo: add_filter( 'trekways_trip_block_editor', '__return_true' );
- Open a trip, fill the "Trip page" box tabs, Update, view the trip.
- If you use LiteSpeed Cache: exclude trip pages from cache or enable ESI for
  the nonce, otherwise forms fail after the cached nonce expires (12-24 h).
