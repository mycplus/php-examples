<?php

// Reads a file of any size and hands over one element after the other.
function each_element(string $file, string $name): Generator
{
    $before = libxml_use_internal_errors(true);
    libxml_clear_errors();
    $reader = new XMLReader();
    if (!@$reader->open($file)) {
        libxml_use_internal_errors($before);
        throw new XmlProblem("Cannot read $file");
    }

    $problems = '';
    try {
        $more = $reader->read();
        while ($more) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === $name) {
                $element = $reader->readOuterXml();
                $problems .= xml_problems(LIBXML_ERR_FATAL);
                if ($element !== '') {
                    yield parse_xml($element);
                }
                $more = $reader->next();
            } else {
                $more = $reader->read();
            }
        }
        $problems .= xml_problems(LIBXML_ERR_FATAL);
        if ($problems !== '') {
            throw new XmlProblem($problems);
        }
    } finally {
        $reader->close();
        libxml_use_internal_errors($before);
    }
}
