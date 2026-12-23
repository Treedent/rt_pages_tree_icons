/*
 * This file is part of the "rt_pages_tree_icons" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

/**
 * Page icon chooser (module "list" action).
 */
import '@typo3/backend/input/clearable.js';
import Modal from '@typo3/backend/modal.js';
import Severity from '@typo3/backend/severity.js';
import { enableKeyboard, loadInto, markCurrent } from '@syradev/rt-pages-tree-icons/shared.js';

const iconsContainer = document.querySelector('#icons-container');
const newIcon = document.querySelector('#newIcon');
const newSubIcon = document.querySelector('#newSubIcon');
const setSubpagesIconsForm = document.querySelector('#setSubpagesIconsForm');
const pageId = document.querySelector('#pageId');
const searchWords = document.querySelector('#search-words');

const loadIcons = () => {
  loadInto(iconsContainer, 'rt_pages_tree_icons_all', {
    // Icon that "Apply" would save: the current one, or the one chosen before a search was cleared
    pageModule: newIcon.value,
    pageId: pageId.value,
    pageDoktype: document.querySelector('#pageDoktype').value,
    pageNavHide: document.querySelector('#pageNavHide').value,
    pageIsSiteroot: document.querySelector('#pageIsSiteroot').value,
  });
};

if (iconsContainer !== null && pageId !== null) {
  enableKeyboard(iconsContainer);
  iconsContainer.addEventListener('click', (e) => {
    const li = e.target.closest('li');
    if (li && li.dataset.icon !== undefined) {
      markCurrent(li);
      newIcon.value = li.dataset.icon;
      newSubIcon.value = li.dataset.icon;
    }
  }, true);

  const setSubpages = document.querySelector('a[data-name="_setsubpages"], button[name="_setsubpages"]');
  if (setSubpages !== null) {
    setSubpages.addEventListener('click', (e) => {
      e.preventDefault();
      // The icons of all the subpages are replaced: the editor confirms first
      const texts = setSubpagesIconsForm.dataset;
      const modal = Modal.confirm(texts.confirmTitle, texts.confirmMessage, Severity.warning, [
        { text: texts.confirmCancel, active: true, btnClass: 'btn-default', name: 'cancel' },
        { text: texts.confirmApply, btnClass: 'btn-warning', name: 'apply' },
      ]);
      modal.addEventListener('button.clicked', (event) => {
        modal.hideModal();
        if (event.target.name === 'apply') {
          setSubpagesIconsForm.submit();
        }
      });
    });
  }

  if (searchWords !== null) {
    searchWords.clearable({ onClear: loadIcons });
  }

  loadIcons();
}
