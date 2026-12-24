<?php

namespace App\Enums;

enum LoginEventType: string
{
    case LoginSuccess = 'LOGIN_SUCCESS';
    case LoginFailed = 'LOGIN_FAILED';
    case Logout = 'LOGOUT';
}
