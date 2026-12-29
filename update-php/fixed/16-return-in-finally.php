<?php
function settings()
{
    try {
        throw new Exception('settings.ini is missing');
    } catch (Exception $e) {
        error_log($e->getMessage());
        return [];
    }
}
echo count(settings()), " settings\n";
