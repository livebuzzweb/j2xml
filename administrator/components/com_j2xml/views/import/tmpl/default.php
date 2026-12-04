<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_j2xml
 *
 * @version     __DEPLOY_VERSION__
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

defined('_JEXEC') or die();

JFactory::getApplication()->getLanguage()->load('com_j2xml.sys');
JFactory::getDocument()->getWebAssetManager()->useScript('showon');
?>
<form method="post" enctype="multipart/form-data" id="adminForm"
	action="<?php echo JRoute::_('index.php?option=com_j2xml'); ?>">
	<div class="mb-3">
		<label for="install_package"><?php echo JText::_('COM_J2XML_PACKAGEIMPORTER_DATA_FILE'); ?></label>
		<input class="form-control" type="file" id="install_package" name="install_package"
			accept=".xml,.gz" required>
	</div>

	<details class="mb-3">
		<summary><?php echo JText::_('JOPTIONS'); ?></summary>
		<?php foreach ($this->form->getFieldsets() as $fieldset) : ?>
			<?php if ($fieldset->name !== 'details') : ?>
				<?php echo $this->form->renderFieldset($fieldset->name); ?>
			<?php endif; ?>
		<?php endforeach; ?>
	</details>

	<input type="hidden" name="installtype" value="upload">
	<input type="hidden" name="task" value="import.import">
	<?php echo JHtml::_('form.token'); ?>
	<button class="btn btn-primary" type="submit"><?php echo JText::_('COM_J2XML_IMPORT'); ?></button>
</form>

<form class="mt-4" method="post" action="<?php echo JRoute::_('index.php?option=com_j2xml&task=diagnostics'); ?>">
	<?php if ((int) JFactory::getApplication()->getSession()->get('com_j2xml.diagnostics_until', 0) > time()) : ?>
		<button type="submit" class="btn btn-secondary"><?php echo JText::_('COM_J2XML_STOP_DIAGNOSTICS'); ?></button>
	<?php else : ?>
		<p><label><input type="checkbox" name="diagnostics_acknowledged" value="1" required>
			<?php echo JText::_('COM_J2XML_CONFIRM_DIAGNOSTICS'); ?></label></p>
		<button type="submit" class="btn btn-secondary"><?php echo JText::_('COM_J2XML_START_DIAGNOSTICS'); ?></button>
	<?php endif; ?>
	<?php echo JHtml::_('form.token'); ?>
</form>
