<?php

use App\Models\KitchenStation;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('outlets.{outletId}', function (User $user, int $outletId) {
    return $user->canAccessOutlet($outletId);
});

Broadcast::channel('kds.{stationId}', function (User $user, int $stationId) {
    $station = KitchenStation::find($stationId);

    return $station && $user->canAccessOutlet($station->outlet_id);
});
