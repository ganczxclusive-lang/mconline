import { ManualStubGateway } from './ManualStubGateway.js';

/**
 * Registry of available payment gateway drivers.
 * To plug in a new provider later (e.g. YooKassa, Stripe, Robokassa, CryptoCloud):
 *   1. Create `src/payments/YourGateway.js` extending `PaymentGateway`.
 *   2. Register an instance below under a unique lowercase slug.
 *   3. Set `PAYMENT_GATEWAY=<slug>` in `.env`.
 */
const registry = new Map([['manual_stub', new ManualStubGateway()]]);

/**
 * Register a custom payment gateway driver at runtime.
 * @param {import('./PaymentGateway.js').PaymentGateway} gateway
 */
export function registerGateway(gateway) {
  const name = String(gateway.getName() || '').trim().toLowerCase();
  if (!name) {
    throw new Error('Payment gateway name must be non-empty');
  }
  registry.set(name, gateway);
}

/**
 * Look up a gateway driver by identifier.
 * @param {string} name
 * @returns {import('./PaymentGateway.js').PaymentGateway | null}
 */
export function getGateway(name) {
  const key = String(name || '').trim().toLowerCase();
  return registry.get(key) || null;
}

/**
 * Resolve the currently active payment gateway configured via `PAYMENT_GATEWAY`.
 * Falls back safely to `manual_stub` if unset or unrecognized.
 * @param {string} [overrideName]
 * @returns {import('./PaymentGateway.js').PaymentGateway}
 */
export function getActiveGateway(overrideName) {
  const configured = overrideName || process.env.PAYMENT_GATEWAY || 'manual_stub';
  return getGateway(configured) || registry.get('manual_stub');
}

/**
 * List all registered gateway identifiers.
 * @returns {string[]}
 */
export function listGateways() {
  return Array.from(registry.keys());
}
