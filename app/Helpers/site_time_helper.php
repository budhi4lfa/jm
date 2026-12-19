<?php

function jm_timezone_code(): string
{
    return service('siteTimezone')->code();
}

function jm_timezone(): DateTimeZone
{
    return service('siteTimezone')->zone();
}

function jm_datetime(string $utc, string $pattern = 'd/m/Y H:i', bool $label = true): string
{
    return service('siteTimezone')->formatUtc($utc, $pattern, $label);
}
