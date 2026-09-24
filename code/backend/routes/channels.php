<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('vehicle-logs', function ( ) {
    // return (int) $user->id === (int) $id;
    return true;
});


Broadcast::channel('violation-logs', function ( ) {
    // return (int) $user->id === (int) $id;
    return true;
});
