<?php

use App\Support\Tenancy\InvitationCodes;
use Illuminate\Support\Facades\Schedule;

Schedule::call(fn (InvitationCodes $invitations) => $invitations->deleteExpired())
    ->daily()
    ->description('Delete expired organization invitations');
