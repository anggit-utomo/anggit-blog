<?php

use Marko\Config\Env;

return [
    "asset_entry" => Env::string(
        "INERTIA_REACT_CLIENT_ENTRY",
        "app/react-web/resources/js/app.jsx",
    ),
];
