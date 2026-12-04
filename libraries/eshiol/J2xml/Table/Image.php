<?php
/**
 * @package     Joomla.Libraries
 * @subpackage  eshiol.J2XML
 *
 * @version     __DEPLOY_VERSION__
 * @since       18.8.310
 *
 * @author      Helios Ciancio <info (at) eshiol (dot) it>
 * @link        https://www.eshiol.it
 * @copyright   Copyright (C) 2010 - 2023 Helios Ciancio. All Rights Reserved
 * @license     http://www.gnu.org/licenses/gpl-3.0.html GNU/GPL v3
 * J2XML is free software. This version may have been modified pursuant
 * to the GNU General Public License, and as distributed it includes or
 * is derivative of works licensed under the GNU General Public License
 * or other free or open source software licenses.
 */
namespace eshiol\J2xml\Table;
defined('JPATH_PLATFORM') or die();

\JLoader::import('joomla.filesystem.file');
\JLoader::import('joomla.filesystem.folder');

/**
 *
 * Image Table
 *
 */
class Image
{

	/**
	 * Import data
	 *
	 * @param \SimpleXMLElement $xml
	 *			xml
	 * @param \JRegistry $params
	 *			@option int 'images' 1: Yes, if not exists; 2: Yes, overwrite
	 *			if exists
	 *			@option string 'context'
	 *
	 * @throws
	 * @return void
	 * @access public
	 *
	 * @since 18.8.310
	 */
	public static function import ($xml, &$params)
	{
		\JLog::add(new \JLogEntry(__METHOD__, \JLog::DEBUG, 'com_j2xml'));

		$import_images = $params->get('images', 0);
		if ($import_images == 0)
		{
			return;
		}

		$total = 0;
		foreach ($xml->img as $image)
		{
			$path = self::mediaPath((string) $image['src'], true);
			$encoded = (string) $image;
			if ($path === null || strlen($encoded) > self::MAX_IMAGE_BYTES * 4 / 3 + 4)
			{
				\JLog::add('Skipped invalid or oversized image.', \JLog::WARNING, 'lib_j2xml');
				continue;
			}

			$data = base64_decode($encoded, true);
			if ($data === false || !self::isImage($path, $data))
			{
				\JLog::add('Skipped invalid image data.', \JLog::WARNING, 'lib_j2xml');
				continue;
			}
			$total += strlen($data);
			if ($total > self::MAX_TOTAL_BYTES)
			{
				\JLog::add('Stopped image import at the total size limit.', \JLog::WARNING, 'lib_j2xml');
				break;
			}

			$overwrite = (int) $import_images === 2 && \JFactory::getUser()->authorise('core.admin');
			if (is_file($path) && !$overwrite)
			{
				continue;
			}

			// many thx to Stefanos Tzigiannis
			$folder = dirname($path);
			if ((!is_dir($folder) && !@mkdir($folder, 0755, true)) ||
				self::mediaPath((string) $image['src'], false, true) !== $path)
			{
				\JLog::add('Could not prepare the image destination.', \JLog::WARNING, 'lib_j2xml');
				continue;
			}

			// Publish the completed file atomically. A hard link cannot overwrite an existing file.
			$temporary = tempnam($folder, '.j2xml-');
			if ($temporary === false || dirname($temporary) !== $folder)
			{
				if ($temporary !== false)
				{
					unlink($temporary);
				}
				continue;
			}
			try
			{
				if (file_put_contents($temporary, $data) !== strlen($data) ||
					!chmod($temporary, 0644) ||
					!($overwrite ? @rename($temporary, $path) : @link($temporary, $path)))
				{
					\JLog::add('Could not write an imported image.', \JLog::WARNING, 'lib_j2xml');
				}
			}
			finally
			{
				if (is_file($temporary))
				{
					unlink($temporary);
				}
			}
		}
	}

	/**
	 * Export data
	 *
	 * @param string $_image
	 *			the image to be exported
	 * @param \SimpleXMLElement $xml
	 *			xml
	 * @param array $options
	 *
	 * @throws
	 * @return void
	 * @access public
	 *
	 * @since 18.8.310
	 */
	public static function export ($image, &$xml, $options)
	{
		\JLog::add(new \JLogEntry(__METHOD__, \JLog::DEBUG, 'com_j2xml'));
		// Joomla 4
		$image = explode('#', (string) $image, 2)[0];
		$path = self::mediaPath($image);
		if ($path === null || !is_file($path))
		{
			return;
		}

		$src = htmlentities($image, ENT_QUOTES, 'UTF-8');
		$encodedBytes = 0;
		foreach ($xml->img as $existing)
		{
			if ((string) $existing['src'] === $src)
			{
				return;
			}
			$encodedBytes += strlen((string) $existing);
		}

		$data = file_get_contents($path, false, null, 0, self::MAX_IMAGE_BYTES + 1);
		if ($data !== false && self::isImage($path, $data))
		{
			$encoded = base64_encode($data);
			if ($encodedBytes + strlen($encoded) > self::MAX_TOTAL_BYTES * 4 / 3)
			{
				throw new \RuntimeException('Image export exceeds the 40 MiB total image limit.');
			}
			$img = $xml->addChild('img', $encoded);
			$img->addAttribute('src', $src);
		}
	}

	private const MAX_IMAGE_BYTES = 8 * 1024 * 1024;
	private const MAX_TOTAL_BYTES = 40 * 1024 * 1024;
	private const IMAGE_TYPES = array(
		'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
		'gif' => 'image/gif', 'webp' => 'image/webp', 'avif' => 'image/avif',
	);

	private static function mediaPath($reference, $allowMissingParents = false, $allowMissingFile = false)
	{
		$path = rawurldecode(html_entity_decode($reference, ENT_QUOTES, 'UTF-8'));
		$parts = explode('/', $path);
		$media = trim(\JComponentHelper::getParams('com_media')->get('image_path', 'images'), '/');
		if ($media === '' || strpos($path, $media . '/') !== 0)
		{
			return null;
		}

		$file = end($parts);
		$extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
		if (!isset(self::IMAGE_TYPES[$extension]) ||
			preg_match('/\.(?:php\d*|phtml|pht|phar|cgi|pl|shtml|asp[x]?|jsp)(?:\.|$)/i', $file))
		{
			return null;
		}

		$current = realpath(JPATH_SITE);
		if ($current === false)
		{
			return null;
		}
		$last = count($parts) - 1;
		foreach ($parts as $index => $part)
		{
			if ($part === '' || $part[0] === '.' || trim($part) !== $part ||
				strpbrk($part, "\\:%?#") !== false || preg_match('/[\x00-\x1f\x7f]/', $part))
			{
				return null;
			}

			$current .= DIRECTORY_SEPARATOR . $part;
			clearstatcache(true, $current);
			if (is_link($current))
			{
				return null;
			}
			if ($index < $last && !is_dir($current) &&
				(!$allowMissingParents || file_exists($current)))
			{
				return null;
			}
		}

		return is_file($current) || (($allowMissingParents || $allowMissingFile) && !file_exists($current))
			? $current : null;
	}

	private static function isImage($path, $data)
	{
		if (strlen($data) > self::MAX_IMAGE_BYTES)
		{
			return false;
		}
		$info = @getimagesizefromstring($data);
		$extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

		return $info !== false && $info['mime'] === self::IMAGE_TYPES[$extension];
	}
}
