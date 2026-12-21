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
import { loadInto, markCurrent } from '@syradev/rt-pages-tree-icons/shared.js';

const iconsContainer = document.querySelector('#icons-container');
const newIcon = document.querySelector('#newIcon');
const newSubIcon = document.querySelector('#newSubIcon');
const setSubpagesIconsForm = document.querySelector('#setSubpagesIconsForm');
const pageId = document.querySelector('#pageId');
const searchWords = document.querySelector('#search-words');

const loadIcons = () => {
  loadInto(iconsContainer, 'get_allIcons', {
    pageModule: document.querySelector('#pageModule').value,
    pageDoktype: document.querySelector('#pageDoktype').value,
    pageNavHide: document.querySelector('#pageNavHide').value,
    pageIsSiteroot: document.querySelector('#pageIsSiteroot').value,
  });
};

if (iconsContainer !== null && pageId !== null) {
  iconsContainer.addEventListener('click', (e) => {
    const li = e.target.closest('li');
    if (li && li.dataset.icon !== undefined) {
      markCurrent(li);
      newIcon.value = li.dataset.icon;
      newSubIcon.value = li.dataset.icon;
    }
  }, true);

  const setSubpages = document.querySelector('a[data-name="_setsubpages"]');
  if (setSubpages !== null) {
    setSubpages.addEventListener('click', (e) => {
      if (e.currentTarget.dataset.value === '2') {
        setSubpagesIconsForm.submit();
      }
    });
  }

  if (searchWords !== null) {
    searchWords.clearable({ onClear: loadIcons });
  }

  loadIcons();
}
