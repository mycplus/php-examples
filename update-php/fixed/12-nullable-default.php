<?php
class Logger
{
}
function save(string $text, ?Logger $logger = null)
{
    return $logger === null ? 'no logger' : 'logger';
}
echo save('Hello'), "\n";
