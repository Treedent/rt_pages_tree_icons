/*
 * This file is part of the "rt_pages_tree_icons" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

/**
 * Icon search field of the module docheader.
 */
import Notification from '@typo3/backend/notification.js';
import { loadInto } from '@syradev/rt-pages-tree-icons/shared.js';

const searchWords = document.querySelector('#search-words');
const btnSearch = document.querySelector('#btn-search');
const searchWarningTitle = document.querySelector('#searchWarningTitle');
const searchWarningMessage = document.querySelector('#searchWarningMessage');
const iconsContainer = document.querySelector('#icons-container');

const doSearch = () => {
  if (searchWords.value.trim().length > 0) {
    // Icon chosen in the module (#newIcon) or in the icons usage helper (#iconName)
    const selectedIcon = document.querySelector('#newIcon, #iconName')?.value ?? '';
    loadInto(iconsContainer, 'rt_pages_tree_icons_search', {
      searchWords: searchWords.value,
      selectedIcon,
      pageId: document.querySelector('#pageId')?.value ?? 0,
      pageDoktype: document.querySelector('#pageDoktype')?.value ?? 1,
    });
  } else {
    Notification.warning(searchWarningTitle.value, searchWarningMessage.value);
  }
};

if (searchWords !== null && btnSearch !== null && iconsContainer !== null) {
  btnSearch.addEventListener('click', doSearch);
  searchWords.addEventListener('keyup', (e) => {
    if (e.key === 'Enter') {
      doSearch();
    }
  });
}
