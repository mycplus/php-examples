<?php
function settings()
{
    try {
        throw new Exception('settings.ini is missing');
    } finally {
        return [];
    }
}
echo count(settings()), " settings\n";
