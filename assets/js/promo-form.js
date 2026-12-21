(() => {
  const promoType = document.getElementById('promo-type');
  const multiplierField = document.getElementById('stamp-multiplier-field');
  const offerFields = document.getElementById('offer-fields');
  const weekdaysField = document.getElementById('weekdays-field');
  const offerType = document.getElementById('offer-type');
  const offerValueField = document.getElementById('offer-value-field');
  const offerValue = document.getElementById('offer-value');
  const offerValueLabel = document.getElementById('offer-value-label');
  const details = document.querySelector('[name="offer_details"]');

  if (!promoType || !multiplierField || !offerFields || !weekdaysField || !offerType || !offerValueField || !offerValue || !offerValueLabel || !details) return;

  const syncPromoType = () => {
    multiplierField.hidden = promoType.value !== 'multiplier';
    offerFields.hidden = promoType.value !== 'redeemable';
    weekdaysField.hidden = promoType.value === 'redeemable';
    syncOfferType();
  };

  const syncOfferType = () => {
    const usesValue = offerType.value === 'percentage' || offerType.value === 'fixed';
    const requiresDetails = ['bogo', 'free_item', 'custom'].includes(offerType.value);
    offerValueField.hidden = !usesValue;
    offerValue.required = usesValue && promoType.value === 'redeemable';
    offerValue.max = offerType.value === 'percentage' ? '100' : '1000000';
    offerValueLabel.textContent = offerType.value === 'percentage' ? 'Percentage off' : 'Amount off (₱)';
    details.required = requiresDetails && promoType.value === 'redeemable';
  };

  promoType.addEventListener('change', syncPromoType);
  offerType.addEventListener('change', syncOfferType);
  syncPromoType();
})();
