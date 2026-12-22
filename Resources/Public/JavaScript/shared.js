/*
 * This file is part of the "rt_pages_tree_icons" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

/**
 * Shared helpers of the Page Tree Icons module.
 */
import AjaxRequest from '@typo3/core/ajax/ajax-request.js';

/**
 * Spinner markup, read from the <template id="rt-spinner"> element of the module view
 * (an inline <script> would be blocked by the backend Content-Security-Policy).
 */
export function spinner() {
  const template = document.querySelector('#rt-spinner');
  return template ? template.innerHTML : '';
}

/**
 * Loads HTML from an AJAX route into a container.
 */
export function loadInto(container, routeName, body) {
  container.innerHTML = spinner();
  return new AjaxRequest(TYPO3.settings.ajaxUrls[routeName]).post(body).then(
    async (response) => {
      container.innerHTML = await response.resolve();
    },
    (error) => {
      console.error('Request failed because of error: ' + error.status + ' ' + error.statusText);
    }
  );
}

/**
 * Marks the clicked icon of a list as current.
 */
export function markCurrent(li) {
  li.parentElement.querySelectorAll('li.icon-current').forEach((icon) => {
    icon.classList.remove('icon-current');
    icon.setAttribute('aria-pressed', 'false');
  });
  li.classList.add('icon-current');
  li.setAttribute('aria-pressed', 'true');
}

/**
 * Keyboard access to the icons (role="button"): Enter or Space chooses the focused icon, as a click
 */
export function enableKeyboard(container) {
  container.addEventListener('keydown', (e) => {
    if (e.key !== 'Enter' && e.key !== ' ') {
      return;
    }
    const li = e.target.closest('li[data-icon]');
    if (li) {
      e.preventDefault();
      li.click();
    }
  });
}
