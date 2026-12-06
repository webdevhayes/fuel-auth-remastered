<?php

/** A custom provider callback can complete without mapping a remote identity. */
class OpauthIdentitylessProvider extends \Auth\Auth_Opauth
{
    protected function callback()
    {
        // An extension may handle its own transport but produce no identity.
    }
}
