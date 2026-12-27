/**
 * Base contract for pluggable payment gateways (Node.js equivalent of PaymentGatewayInterface).
 *
 * Every concrete driver (e.g. ManualStubGateway, StripeGateway, YooKassaGateway, RobokassaGateway)
 * must extend this class and override `getName()`, `createPayment()`, and `handleWebhook()`.
 */
export class PaymentGateway {
  /**
   * Machine-readable gateway identifier stored in `payments.gateway`.
   * @returns {string}
   */
  getName() {
    throw new Error('PaymentGateway.getName() must be implemented by subclass');
  }

  /**
   * Whether the gateway processes real automated online checkouts.
   * @returns {boolean}
   */
  isOnlineEnabled() {
    return true;
  }

  /**
   * Create a checkout session/invoice and return the redirect URL for the user.
   *
   * @param {number} paymentId Internal order ID in the `payments` table.
   * @param {number} amount Total server-calculated amount.
   * @param {string} currency ISO 4217 currency code (e.g. 'USD', 'RUB').
   * @param {string} description Human-readable order description.
   * @returns {Promise<string>|string} Redirect URL for checkout or pending order page.
   */
  createPayment(paymentId, amount, currency, description) {
    void paymentId;
    void amount;
    void currency;
    void description;
    throw new Error('PaymentGateway.createPayment() must be implemented by subclass');
  }

  /**
   * Verify an incoming webhook/notification signature and return the verified internal payment ID.
   * Return `null` if verification fails or the notification is not a completed payment event.
   *
   * @param {Record<string, unknown>} requestData Parsed webhook body/payload.
   * @param {Record<string, string | string[] | undefined>} headers HTTP request headers.
   * @returns {Promise<number | null>|number | null}
   */
  handleWebhook(requestData, headers) {
    void requestData;
    void headers;
    throw new Error('PaymentGateway.handleWebhook() must be implemented by subclass');
  }
}
