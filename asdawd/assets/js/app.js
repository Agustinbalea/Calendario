const sidebar = document.querySelector('[data-sidebar]');
document.querySelector('[data-menu]')?.addEventListener('click', () => sidebar?.classList.toggle('open'));

function formatMoney(value) {
  return '$ ' + Number(value || 0).toLocaleString('es-UY', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function updateSaleTotal() {
  let total = 0;
  document.querySelectorAll('[data-items] .item-row').forEach((row) => {
    const option = row.querySelector('[data-product]')?.selectedOptions[0];
    const qty = Number(row.querySelector('[data-qty]')?.value || 0);
    total += Number(option?.dataset.price || 0) * qty;
  });
  const output = document.querySelector('[data-total]');
  if (output) output.textContent = formatMoney(total);
}

function updateInvoiceTotal() {
  let subtotal = 0;
  document.querySelectorAll('[data-invoice-items] .invoice-line').forEach((row) => {
    subtotal += Number(row.querySelector('[data-inv-qty]')?.value || 0) * Number(row.querySelector('[data-inv-price]')?.value || 0);
  });
  const output = document.querySelector('[data-invoice-total]');
  if (output) output.textContent = formatMoney(subtotal * 1.22);
}

document.addEventListener('input', (event) => {
  if (event.target.matches('[data-product], [data-qty]')) updateSaleTotal();
  if (event.target.matches('[data-inv-qty], [data-inv-price]')) updateInvoiceTotal();
});
document.addEventListener('change', (event) => {
  if (event.target.matches('[data-product]')) updateSaleTotal();
  if (event.target.matches('[data-client-select]')) {
    const opt = event.target.selectedOptions[0];
    document.querySelector('[data-client-name]').value = opt?.dataset.name || '';
    document.querySelector('[data-client-doc]').value = opt?.dataset.doc || '';
  }
});

document.querySelector('[data-add-item]')?.addEventListener('click', () => {
  const box = document.querySelector('[data-items]');
  const first = box?.querySelector('.item-row');
  if (!box || !first) return;
  const clone = first.cloneNode(true);
  clone.querySelectorAll('select,input').forEach((el) => { if (el.tagName === 'SELECT') el.selectedIndex = 0; else el.value = el.name.includes('cantidad') ? 1 : ''; });
  box.appendChild(clone);
  updateSaleTotal();
});

document.querySelector('[data-add-invoice-item]')?.addEventListener('click', () => {
  const box = document.querySelector('[data-invoice-items]');
  const first = box?.querySelector('.invoice-line');
  if (!box || !first) return;
  const clone = first.cloneNode(true);
  clone.querySelectorAll('input').forEach((el) => { el.value = el.name.includes('cantidad') ? 1 : ''; });
  box.appendChild(clone);
  updateInvoiceTotal();
});

document.addEventListener('click', (event) => {
  if (!event.target.matches('[data-remove]')) return;
  const row = event.target.closest('.item-row');
  const parent = row?.parentElement;
  if (parent && parent.children.length > 1) row.remove();
  updateSaleTotal();
  updateInvoiceTotal();
});

updateSaleTotal();
updateInvoiceTotal();
