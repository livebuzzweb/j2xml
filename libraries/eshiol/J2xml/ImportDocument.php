<?php

namespace eshiol\J2xml;

defined('_JEXEC') or die();

final class ImportDocument
{
	public const MAX_BYTES = 64 * 1024 * 1024;

	public static function read($path)
	{
		$size = is_file($path) ? filesize($path) : false;
		if ($size === false || $size < 1 || $size > self::MAX_BYTES)
		{
			return false;
		}

		$bytes = file_get_contents($path, false, null, 0, self::MAX_BYTES + 1);
		if ($bytes === false || strlen($bytes) > self::MAX_BYTES)
		{
			return false;
		}

		if (strncmp($bytes, "\x1f\x8b", 2) === 0)
		{
			return function_exists('gzdecode') ? @gzdecode($bytes, self::MAX_BYTES) : false;
		}

		return $bytes;
	}

	public static function parse($bytes)
	{
		if (!is_string($bytes) || $bytes === '' || strlen($bytes) > self::MAX_BYTES ||
			strpos($bytes, "\0") !== false || preg_match('//u', $bytes) !== 1 ||
			preg_match('/<!\s*(?:DOCTYPE|ENTITY)\b/i', $bytes) ||
			(preg_match('/^\s*<\?xml\s+[^?]*\bencoding\s*=\s*([\x22\x27])([^\x22\x27]+)\1/i',
				ltrim($bytes, "\xEF\xBB\xBF"), $declaration) && strcasecmp($declaration[2], 'UTF-8') !== 0))
		{
			return false;
		}

		$xml = @simplexml_load_string($bytes, 'SimpleXMLElement', LIBXML_NONET);

		return $xml !== false && strtolower($xml->getName()) === 'j2xml' ? $xml : false;
	}
}
