/* Status dictionaries shared by storefront and admin.
 * Laravel: PHP backed enums (App\Enums\OrderStatus, QuoteStatus, ArtworkStatus, PaymentStatus).
 * `tone` maps to a .badge--{tone} class.
 */
(function () {
  'use strict';
  MKS.data = MKS.data || {};

  MKS.data.statuses = {
    /* Three INDEPENDENT tracks per order:
     *   order.status        → production / fulfilment (below)
     *   order.paymentStatus → payment
     *   artwork approval    → per artwork record, summarised per item/order (artworkSummary)
     * Laravel: separate enum columns; never derive one from another. */
    order: {
      pending_review:  { label: 'Order review',     tone: 'info',    step: 1, customer: 'We have your order and are reviewing the details.' },
      confirmed:       { label: 'Confirmed',        tone: 'info',    step: 2, customer: 'Order confirmed and scheduled.' },
      in_production:   { label: 'In production',    tone: 'custom',  step: 3, customer: 'Your order is being printed.' },
      ready:           { label: 'Ready',            tone: 'success', step: 4, customer: 'Packed and ready for dispatch or pickup.' },
      shipped:         { label: 'Dispatched',       tone: 'success', step: 5, customer: 'On its way to you.' },
      delivered:       { label: 'Delivered',        tone: 'muted',   step: 6, customer: 'Delivered.' },
      cancelled:       { label: 'Cancelled',        tone: 'danger',  step: 0, customer: 'This order was cancelled.' }
    },
    orderFlow: ['pending_review', 'confirmed', 'in_production', 'ready', 'shipped', 'delivered'],

    /* Summary of all artwork on an item or order */
    artworkSummary: {
      not_required:      { label: 'No artwork needed',  tone: 'muted' },
      awaiting_upload:   { label: 'Artwork needed',     tone: 'warn' },
      in_review:         { label: 'Artwork in review',  tone: 'info' },
      proof_sent:        { label: 'Proof with customer', tone: 'custom' },
      changes_requested: { label: 'Changes requested',  tone: 'danger' },
      approved:          { label: 'Artwork approved',   tone: 'success' }
    },

    /* What kind of line an item is — drives units, specs and production grouping */
    orderTypes: {
      standard: { label: 'Ready-made',           unit: 'pcs' },
      custom:   { label: 'Custom printed',       unit: 'pcs' },
      transfer: { label: 'Print only — transfers / stickers', unit: 'pcs' },
      meter:    { label: 'Print only — by the metre', unit: 'm' },
      quote:    { label: 'Quoted job',           unit: 'job' },
      service:  { label: 'Service / fee',        unit: 'job' }
    },

    payment: {
      unpaid:   { label: 'Unpaid',            tone: 'warn' },
      cod:      { label: 'Cash on delivery',  tone: 'info' },
      transfer_pending: { label: 'Bank transfer pending', tone: 'warn' },
      paid:     { label: 'Marked paid (demo)', tone: 'success' },
      refunded: { label: 'Refunded (demo)',   tone: 'muted' }
    },

    quote: {
      new:        { label: 'New',             tone: 'info' },
      reviewing:  { label: 'In review',       tone: 'warn' },
      quoted:     { label: 'Quote sent',      tone: 'custom' },
      accepted:   { label: 'Accepted',        tone: 'success' },
      rejected:   { label: 'Declined',        tone: 'danger' },
      converted:  { label: 'Converted to order', tone: 'muted' },
      expired:    { label: 'Expired',         tone: 'muted' }
    },

    artwork: {
      awaiting_upload:   { label: 'Artwork needed',    tone: 'warn',    customer: 'Please send your artwork.' },
      in_review:         { label: 'In review',         tone: 'info',    customer: 'Our team is checking your file.' },
      proof_sent:        { label: 'Proof ready',       tone: 'custom',  customer: 'A proof is ready for you to approve.' },
      changes_requested: { label: 'Changes requested', tone: 'danger',  customer: 'Changes requested — the team will send a new proof.' },
      approved:          { label: 'Approved',          tone: 'success', customer: 'Artwork approved for print.' }
    },

    stock: {
      in_stock:      { label: 'In stock',       tone: 'in_stock' },
      low_stock:     { label: 'Low stock',      tone: 'low_stock' },
      out_of_stock:  { label: 'Out of stock',   tone: 'out_of_stock' },
      made_to_order: { label: 'Made to order',  tone: 'made_to_order' },
      quote_only:    { label: 'Quote only',     tone: 'quote_only' }
    },

    lowStockThreshold: 5
  };
})();
