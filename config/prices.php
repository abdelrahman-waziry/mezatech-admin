<?php

return [

    // Sent with every request, so a website can see who is asking and reach you.
    'bot_contact' => env('PRICE_BOT_CONTACT'),

    // Seconds between two requests to the same website. A longer wait in its robots.txt wins.
    'seconds_between_requests' => 2,

    // One job reads pages for this long, then hands over to the next job.
    'seconds_per_job' => 25,

    'max_pages' => 3000,

];
