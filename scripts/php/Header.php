<?php

namespace WebsiteTemplate;

use function array_key_exists;
use function count;
use function in_array;

/**
 * Helper class to work with HTTP headers.
 */
class Header
{
    /** Default range unit used in the Range and Content-Range headers */
    public const string RANGE_UNIT = 'items';

    /** @var string $contentType header default MIME type set to text/html */
    private string $contentType = 'text/html';

    /** @var string $charset default character set to utf-8 */
    private string $charset = 'utf-8';

    /** @var array contains additional response headers */
    private array $headers = [];

    /** @var array $contentTypes MIME types lookup */
    private array $contentTypes = [
        'csv' => 'text/csv',
        'html' => 'text/html',
        'json' => 'application/json',
        'pdf' => 'application/pdf',
        'svg' => 'image/svg+xml',
        'text' => 'text/plain',
        'zip' => 'application/zip',
    ];

    /**
     * Set the MIME type of the header.
     * Abbreviations can be used instead of full MIME type for some content types.
     * @param string $contentType
     */
    public function setContentType(string $contentType): void
    {
        $contentType = array_key_exists($contentType, $this->contentTypes) ? $this->contentTypes[$contentType] : $contentType;
        $this->contentType = $contentType;
    }

    /**
     * Returns the content type (MIME type).
     * @return string
     */
    public function getContentType(): string
    {
        return $this->contentType;
    }

    /**
     * Extracts the range start and end from the request range header, e.g. Range: items=0-24
     * Returns an array with start and end key or null if the range header is not sent,
     * is malformed or uses a different range unit.
     * @param string $unit range unit, defaults to self::RANGE_UNIT (items)
     * @return array{start: int, end: int}|null
     */
    public function getRange(string $unit = self::RANGE_UNIT): ?array
    {
        if (isset($_SERVER['HTTP_RANGE']) &&
            preg_match('/^\s*'.preg_quote($unit, '/').'\s*=\s*(\d+)\s*-\s*(\d+)\s*$/i', $_SERVER['HTTP_RANGE'], $matches) === 1) {

            return ['start' => (int)$matches[1], 'end' => (int)$matches[2]];
        }

        return null;
    }

    /**
     * Creates the content range response header according to RFC 9110, e.g. Content-Range: items 0-24/100
     * Returns an array where the first item is the name of the range header and second the value.
     * Start and end are zero-based and inclusive, e.g. the last item of 100 items is 99. If the total is passed,
     * the end is capped to the last item. If the total is unknown (null), an asterisk is used instead,
     * e.g. items 0-24/*. If the range lies completely outside the total (e.g. there are no items),
     * start-end is replaced by an asterisk to denote an unsatisfied range (RFC 9110, section 14.4).
     * @param array $arrRange array containing start and end
     * @param ?int $numRec total number of items or null if unknown
     * @param string $unit range unit, defaults to self::RANGE_UNIT (items)
     * @return array{0: string, 1: string}
     */
    public function createRange(array $arrRange, ?int $numRec = null, string $unit = self::RANGE_UNIT): array
    {
        $start = (int)$arrRange['start'];
        $end = (int)$arrRange['end'];
        if ($numRec === null) {
            return ['Content-Range', $unit.' '.$start.'-'.$end.'/*'];
        }
        if ($start >= $numRec) {
            return ['Content-Range', $unit.' */'.$numRec];
        }
        $end = min($end, $numRec - 1);

        return ['Content-Range', $unit.' '.$start.'-'.$end.'/'.$numRec];
    }

    /**
     * Returns the character set
     * @return string
     */
    public function getCharset(): string
    {
        return $this->charset;
    }

    /**
     * @param string $charset
     */
    public function setCharset(string $charset): void
    {
        $this->charset = $charset;
    }

    /**
     * Add a header to the headers array.
     * Note: Header with same name will be overwritten no matter its case
     * @param string $name
     * @param string $value
     */
    public function add(string $name, string $value): void
    {
        // ARRAY_FILTER_USE_KEY is only available in php5.6+
        /*
        $this->headers = array_filter($this->headers, function ($key, $name) {
            return strtolower($key) !== strtolower($name);
        }, ARRAY_FILTER_USE_KEY);
        */
        $keys = array_keys($this->headers);
        for ($i = 0, $iMax = count($this->headers); $i < $iMax; $i++) {
            if (strtolower($keys[$i]) === strtolower($name)) {
                unset($this->headers[$keys[$i]]);
            }
        }
        $this->headers[$name] = $value;
    }

    /**
     * Set header disposition to attachment, forcing the browser to offer a download dialog.
     * Note: Content type has to be set separately.
     * @param string $fileName file path
     * @param ?string $fileExtension if not set, assumes the filename already contains the extension
     */
    public function addDownload(string $fileName, ?string $fileExtension = null): void
    {
        $file = $fileExtension === null ? $fileName : $fileName.'.'.$fileExtension;
        $this->add('Expires', 0);
        $this->add('Cache-Control', 'must-revalidate, post-check=0, pre-check=0');
        $this->add('Content-Disposition', 'attachment; filename="'.$file.'"');
    }

    /**
     * Returns the array containing the headers.
     * @return array
     */
    public function get(): array
    {
        return $this->headers;
    }

    /**
     * Enable CORS for the passed origins.
     * Adds the Access-Control-Allow-Origin header to the response only when
     * the origin header is present in the request and the origin is whitelisted.
     * @param array $origins
     * @return string|null returns the matched origin or null
     */
    public function allowOrigins(array $origins): ?string
    {
        // note: the origin header is only sent, when browser is doing a cross-domain request
        $val = $_SERVER['HTTP_ORIGIN'] ?? null;
        if (in_array($val, $origins, true)) {
            $this->add('Access-Control-Allow-Origin', $val);
            $this->add('Vary', 'Origin');

            return $val;
        }

        return null;
    }

    /**
     * Enable CORS for everyone.
     * Adds the Access-Control-Allow-Origin with asterix as a wildcard.
     */
    public function allowOriginsAll(): void
    {
        $this->add('Access-Control-Allow-Origin', '*');
    }
}