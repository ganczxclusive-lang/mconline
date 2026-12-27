import { PaymentGateway } from './PaymentGateway.js';

/**
 * Default manual/stub payment gateway active while online checkout is in development.
 *
 * - Never trusts webhook calls (`handleWebhook` always returns `null`).
 * - Redirects users back to `/premium?pending=<paymentId>` where a localized
 *   notice informs them to contact an administrator for VIP/highlight activation.
 * - Administrators activate, extend, or revoke VIP highlights manually via `/admin/payments`.
 */
export class ManualStubGateway extends PaymentGateway {
  /**
   * @returns {string}
   */
  getName() {
    return 'manual_stub';
  }

  /**
   * @returns {boolean}
   */
  isOnlineEnabled() {
    return false;
  }

  /**
   * @param {number} paymentId
   * @param {number} amount
   * @param {string} currency
   * @param {string} description
   * @returns {string}
   */
  createPayment(paymentId, amount, currency, description) {
    void amount;
    void currency;
    void description;
    const safeId = Number.isInteger(paymentId) && paymentId > 0 ? paymentId : 0;
    return safeId > 0 ? `/premium?pending=${encodeURIComponent(String(safeId))}` : '/premium';
  }

  /**
   * Manual orders are never auto-activated via unauthenticated webhooks.
   * @param {Record<string, unknown>} requestData
   * @param {Record<string, string | string[] | undefined>} headers
   * @returns {null}
   */
  handleWebhook(requestData, headers) {
    void requestData;
    void headers;
    return null;
  }
}
