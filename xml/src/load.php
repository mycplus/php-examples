<?php

class XmlProblem extends RuntimeException
{
}

function load_xml(string $file): SimpleXMLElement
{
    $xml = @file_get_contents($file);
    if ($xml === false) {
        throw new XmlProblem("Cannot read $file");
    }
    return parse_xml($xml);
}

function parse_xml(string $xml): SimpleXMLElement
{
    $before = libxml_use_internal_errors(true);
    libxml_clear_errors();
    $document = simplexml_load_string($xml);
    $problems = xml_problems();
    libxml_use_internal_errors($before);

    if ($document === false) {
        throw new XmlProblem($problems === '' ? 'The XML is empty' : $problems);
    }
    return $document;
}

// Returns the collected messages and forgets them.
function xml_problems(int $level = LIBXML_ERR_WARNING): string
{
    $lines = [];
    foreach (libxml_get_errors() as $error) {
        if ($error->level >= $level) {
            $lines[] = "Line $error->line, column $error->column: " . trim($error->message);
        }
    }
    libxml_clear_errors();
    return implode("\n", $lines);
}

function validate_xml(string $file, string $schema): void
{
    $before = libxml_use_internal_errors(true);
    libxml_clear_errors();
    $document = new DOMDocument();
    $valid = $document->load($file) && $document->schemaValidate($schema);
    $problems = xml_problems();
    libxml_use_internal_errors($before);

    if (!$valid) {
        throw new XmlProblem($problems);
    }
}
