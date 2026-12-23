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
import Notification from '@typo3/backend/notification.js';
// Tabs of the icon lists (TYPO3 v14 replaced the Bootstrap tabs)
import '@typo3/backend/tab.js';

/**
 * Spinner markup, read from the <template id="rt-spinner"> element of the module view
 * (an inline <script> would be blocked by the backend Content-Security-Policy).
 */
export function spinner() {
  const template = document.querySelector('#rt-spinner');
  return template ? template.innerHTML : '';
}

/**
 * Tells the editor that a request failed (texts of the <template id="rt-spinner"> element).
 */
export function notifyFailure(error) {
  const texts = document.querySelector('#rt-spinner')?.dataset ?? {};
  const status = [error?.response?.status, error?.response?.statusText].filter(Boolean).join(' ');
  console.error('Request failed', error);
  Notification.error(texts.errorTitle ?? '', [texts.errorMessage, status && `(${status})`].filter(Boolean).join(' '));
}

const lastRequests = new WeakMap();

/**
 * Loads HTML from an AJAX route into a container. Only the answer to the last request of the
 * container is shown: a slow search must not replace a newer one.
 */
export function loadInto(container, routeName, body) {
  const request = (lastRequests.get(container) ?? 0) + 1;
  lastRequests.set(container, request);
  container.innerHTML = spinner();
  return new AjaxRequest(TYPO3.settings.ajaxUrls[routeName]).post(body).then(
    async (response) => {
      const html = await response.resolve();
      if (request === lastRequests.get(container)) {
        container.innerHTML = html;
      }
    },
    (error) => {
      if (request === lastRequests.get(container)) {
        container.innerHTML = '';
        notifyFailure(error);
      }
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
