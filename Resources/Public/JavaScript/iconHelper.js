/*
 * This file is part of the "rt_pages_tree_icons" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

/**
 * Icons helper (module "iconsHelper" action).
 */
import AjaxRequest from '@typo3/core/ajax/ajax-request.js';
import { copyToClipboard } from '@typo3/backend/copy-to-clipboard.js';
import '@typo3/backend/input/clearable.js';
import { enableKeyboard, loadInto, markCurrent, notifyFailure } from '@syradev/rt-pages-tree-icons/shared.js';

const iconsContainer = document.querySelector('#icons-container');
const newIconContainer = document.querySelector('#new-icon-container');
const iconName = document.querySelector('#iconName');
const iconSize = document.querySelector('#iconSize');
const icon = document.querySelector('#icon');
const copyBtn = document.querySelector('#copyBtn');
const semiTransparent = document.querySelector('#semitransparent');
const searchWords = document.querySelector('#search-words');

// Only the answer to the last request is shown
let lastRequest = 0;

const setNewIcon = () => {
  const request = ++lastRequest;
  new AjaxRequest(TYPO3.settings.ajaxUrls.rt_pages_tree_icons_preview).post({
    newIconName: iconName.value,
    newIconSize: iconSize.value,
    semiTransparent: semiTransparent.checked,
  }).then(
    async (response) => {
      const data = await response.resolve();
      if (request !== lastRequest) {
        return;
      }
      icon.value = data.newIconInfos.icon;
      newIconContainer.innerHTML = data.newIconInfos.partialView;
    },
    (error) => {
      if (request === lastRequest) {
        notifyFailure(error);
      }
    }
  );
};

const loadIcons = () => loadInto(iconsContainer, 'rt_pages_tree_icons_all', {
  action: 'iconsHelper',
  pageModule: iconName.value,
});

if (iconsContainer !== null && iconSize !== null) {
  enableKeyboard(iconsContainer);
  iconsContainer.addEventListener('click', (e) => {
    const li = e.target.closest('li');
    if (li && li.dataset.icon !== undefined) {
      markCurrent(li);
      iconName.value = li.dataset.icon;
      setNewIcon();
    }
  }, true);

  iconSize.addEventListener('change', setNewIcon);
  semiTransparent.addEventListener('click', setNewIcon);

  // Core copy function: falls back when the Clipboard API is not available (not HTTPS)
  // and notifies the success or the failure
  copyBtn.addEventListener('click', () => {
    copyToClipboard(`<core:icon identifier="${icon.value}" size="${iconSize.value}"/>`);
  });

  if (searchWords !== null) {
    searchWords.clearable({ onClear: loadIcons });
  }

  loadIcons();
}
