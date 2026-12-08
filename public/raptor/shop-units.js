'use strict';
document.querySelectorAll('.shop-unit-order').forEach(form => {
 const input=form.querySelector('[name=units]'),period=form.querySelector('[name=months]'),output=form.querySelector('.shop-unit-total');
 const update=()=>{
  if(!input.checkValidity()){output.textContent='Choose an amount within the displayed range and step.';return;}
  const selected=period.selectedOptions[0];if(!selected)return;
  const minor=Number(selected.dataset.unitPrice)*Number(input.value);
  if(!Number.isSafeInteger(minor))return;
  output.textContent=`${new Intl.NumberFormat('en-GB',{style:'currency',currency:selected.dataset.currency}).format(minor/100)} per selected billing period, before tax and discounts.`;
 };
 input.addEventListener('input',update);period.addEventListener('change',update);update();
});
