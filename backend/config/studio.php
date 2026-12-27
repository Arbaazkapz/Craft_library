<?php

return ['audience' => env('PUBSUB_AUDIENCE'), 'email' => env('PUBSUB_EMAIL'), 'subscription' => env('PUBSUB_SUBSCRIPTION'), 'enabled' => env('PLAY_ENABLED', false), 'package' => env('PLAY_PACKAGE'), 'key' => env('PLAY_CREDENTIALS')];
