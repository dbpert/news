<?php

return [
    /*
     * Zip-gate root outside public/. Unpack each campaign zip into {gate_path}/{slug}/.
     * Campaign: front_controller, white include + /article/{slug} or /articles/{slug}/, allow = redirect.
     */
    'gate_path' => env('LYNCEUS_GATE_PATH', base_path('lynceus-gate')),
];
